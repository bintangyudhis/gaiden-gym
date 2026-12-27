<?php
namespace App\Services;
use App\Models\Invoice;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
/**
 * Integrasi Midtrans Snap. Token dibuat di server memakai server key,
 * dan invoice hanya ditandai lunas dari notifikasi terverifikasi atau
 * cek status ke API Midtrans, tidak pernah dari redirect browser.
 */
class MidtransService {
    public function configured(): bool {
        return (string) config('services.midtrans.server_key') !== '';
    }
    private function snapUrl(): string {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }
    private function apiUrl(string $path): string {
        $host = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        return $host.$path;
    }
    /**
     * Buat transaksi Snap untuk sisa invoice. Percobaan aktif yang belum
     * kedaluwarsa dipakai lagi supaya member tidak menumpuk tautan bayar.
     */
    public function createAttempt(Invoice $invoice): PaymentAttempt {
        if (! $this->configured()) {
            throw new RuntimeException('Pembayaran online belum dikonfigurasi.');
        }
        if ($invoice->status === 'void') {
            throw new InvalidArgumentException('Invoice sudah dibatalkan.');
        }
        if ($invoice->status === 'paid') {
            throw new InvalidArgumentException('Invoice ini sudah lunas.');
        }
        $balance = $invoice->balance();
        if ($balance <= 0) {
            throw new InvalidArgumentException('Invoice ini sudah lunas.');
        }
        $active = $invoice->activePaymentAttempt();
        if ($active && $active->amount === $balance && $active->snap_token) {
            return $active;
        }
        // Percobaan lama dengan jumlah yang sudah tidak cocok
        // dimatikan supaya tidak bisa dibayar dobel.
        $invoice->paymentAttempts()->pending()
            ->update(['status' => 'cancelled']);
        $orderId = $invoice->number.'-'.now()->format('ymdHis').Str::upper(Str::random(4));
        $member = $invoice->member;
        try {
            $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()->timeout(15)->post($this->snapUrl(), [
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $balance],
                'customer_details' => array_filter([
                    'first_name' => $member?->name,
                    'email' => $member?->email,
                    'phone' => $member?->phone,
                ]),
                'item_details' => [[
                    'id' => $invoice->number,
                    'price' => $balance,
                    'quantity' => 1,
                    'name' => 'Invoice Gaiden Gym '.$invoice->number,
                ]],
                'expiry' => ['unit' => 'day', 'duration' => 1],
            ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Midtrans tidak bisa dihubungi, coba lagi sebentar lagi.');
        }
        if (! $response->successful() || ! $response->json('token')) {
            throw new RuntimeException('Midtrans menolak membuat transaksi, coba lagi sebentar lagi.');
        }
        return PaymentAttempt::create([
            'invoice_id' => $invoice->id,
            'gateway' => 'midtrans',
            'order_id' => $orderId,
            'amount' => $balance,
            'snap_token' => $response->json('token'),
            'redirect_url' => $response->json('redirect_url'),
            'status' => 'pending',
            'expires_at' => now()->addDay(),
        ]);
    }
    /** signature_key = SHA512(order_id + status_code + gross_amount + server key). */
    public function validSignature(array $payload): bool {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') { return false; }
        $expected = hash('sha512',
            (string) ($payload['order_id'] ?? '')
            .(string) ($payload['status_code'] ?? '')
            .(string) ($payload['gross_amount'] ?? '')
            .$serverKey);
        return hash_equals($expected, (string) ($payload['signature_key'] ?? ''));
    }
    /**
     * Petakan status transaksi Midtrans ke status percobaan lokal.
     * capture hanya lunas bila fraud_status accept, settlement selalu lunas.
     */
    public function mapStatus(array $payload): string {
        return match ((string) ($payload['transaction_status'] ?? '')) {
            'settlement' => 'settled',
            'capture' => ($payload['fraud_status'] ?? 'accept') === 'accept' ? 'settled' : 'failed',
            'pending', 'authorize' => 'pending',
            'expire' => 'expired',
            'cancel' => 'cancelled',
            'deny', 'failure' => 'failed',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'refunded',
            default => 'pending',
        };
    }
    /** Cek status langsung ke Midtrans untuk rekonsiliasi notifikasi yang hilang. */
    public function fetchStatus(PaymentAttempt $attempt): array {
        if (! $this->configured()) {
            throw new RuntimeException('Pembayaran online belum dikonfigurasi.');
        }
        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()->timeout(15)
            ->get($this->apiUrl('/v2/'.rawurlencode($attempt->order_id).'/status'));
        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengambil status dari Midtrans.');
        }
        return (array) $response->json();
    }
    /**
     * Terapkan hasil gateway ke percobaan dan ledger pembayaran.
     * Aman dipanggil berulang: referensi order_id tidak tercatat dua kali.
     */
    public function applyResult(PaymentAttempt $attempt, array $payload): PaymentAttempt {
        return DB::transaction(function () use ($attempt, $payload) {
            $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $status = $this->mapStatus($payload);
            // Lunas adalah status akhir. Notifikasi menyusul yang
            // terlambat tidak boleh menurunkannya, kecuali refund.
            if ($locked->status === 'settled' && ! in_array($status, ['settled', 'refunded'], true)) {
                return $locked;
            }
            if ($status === 'refunded') {
                $payment = \App\Models\Payment::where('reference', $locked->order_id)->first();
                if ($payment && $payment->status === 'confirmed') {
                    app(PaymentService::class)->refund($payment);
                }
            }
            $locked->update([
                'status' => $status,
                'payment_type' => $payload['payment_type'] ?? $locked->payment_type,
                'settled_at' => $status === 'settled' ? ($locked->settled_at ?? now()) : $locked->settled_at,
            ]);
            if ($status === 'settled') {
                $amount = (int) round((float) ($payload['gross_amount'] ?? $locked->amount));
                $invoice = $locked->invoice;
                if ($amount !== $locked->amount) {
                    // Uang masuk tidak sama dengan yang ditagihkan.
                    // Jangan ditebak, catat keras supaya admin memeriksa.
                    Log::warning('Midtrans gross_amount tidak sama dengan percobaan bayar', [
                        'order_id' => $locked->order_id,
                        'attempt_amount' => $locked->amount,
                        'gross_amount' => $amount,
                    ]);
                } elseif ($invoice && $amount > $invoice->balance()) {
                    Log::warning('Midtrans lunas melebihi sisa invoice, perlu pengembalian manual', [
                        'order_id' => $locked->order_id,
                        'invoice' => $invoice->number,
                        'amount' => $amount,
                        'balance' => $invoice->balance(),
                    ]);
                } elseif ($invoice && $amount > 0) {
                    app(PaymentService::class)->record(
                        $invoice, $amount, 'gateway', $locked->order_id, 'midtrans',
                        'Pembayaran online Midtrans'
                    );
                }
            }
            return $locked->refresh();
        });
    }
}
