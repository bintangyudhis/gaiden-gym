<?php
namespace App\Services;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
class PaymentService {
    public const METHODS = ['tunai','transfer','qris','kartu','gateway'];
    /**
     * Catat pembayaran terkonfirmasi. Referensi yang sama tidak pernah
     * tercatat dua kali, jadi callback gateway yang diulang aman.
     */
    public function record(Invoice $invoice, int $amount, string $method = 'transfer', ?string $reference = null, ?string $gateway = null, ?string $note = null): Payment {
        if ($amount <= 0) { throw new InvalidArgumentException('Jumlah pembayaran harus lebih dari nol.'); }
        if (! in_array($method, self::METHODS, true)) { throw new InvalidArgumentException('Metode pembayaran tidak dikenal.'); }
        $reference ??= 'PAY-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        return DB::transaction(function () use ($invoice, $amount, $method, $reference, $gateway, $note) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $existing = Payment::where('reference', $reference)->lockForUpdate()->first();
            if ($existing) {
                // Referensi sama hanya idempoten untuk invoice dan
                // jumlah yang sama, selain itu ditolak terang terangan.
                if ($existing->invoice_id !== $locked->id || $existing->amount !== $amount) {
                    throw new InvalidArgumentException('Referensi pembayaran sudah dipakai untuk pembayaran lain.');
                }
                if ($existing->status === 'confirmed') {
                    return $existing;
                }
                if ($existing->status === 'refunded') {
                    throw new InvalidArgumentException('Pembayaran ini sudah dikembalikan.');
                }
                // Callback pending yang akhirnya terkonfirmasi naik
                // status di baris yang sama, bukan baris baru.
                if ($amount > $locked->balance()) { throw new InvalidArgumentException('Pembayaran melebihi sisa invoice.'); }
                $existing->update(['status' => 'confirmed', 'paid_at' => now(), 'method' => $method]);
                $this->syncInvoice($locked, $method);
                $this->queueReceipt($locked->refresh(), $existing->refresh());
                return $existing;
            }
            if ($locked->status === 'void') { throw new InvalidArgumentException('Invoice sudah dibatalkan.'); }
            if ($amount > $locked->balance()) { throw new InvalidArgumentException('Pembayaran melebihi sisa invoice.'); }
            $payment = Payment::create([
                'invoice_id'=>$locked->id,'member_id'=>$locked->member_id,
                'reference'=>$reference,'amount'=>$amount,'method'=>$method,
                'status'=>'confirmed','gateway'=>$gateway,'paid_at'=>now(),'note'=>$note,
            ]);
            $this->syncInvoice($locked, $method);
            $this->queueReceipt($locked->refresh(), $payment);
            return $payment;
        });
    }
    /** Kembalikan pembayaran terkonfirmasi dan buka lagi invoice bila perlu. */
    public function refund(Payment $payment): Payment {
        return DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'refunded') { return $locked; }
            if ($locked->status !== 'confirmed') { throw new InvalidArgumentException('Hanya pembayaran terkonfirmasi yang bisa dikembalikan.'); }
            $invoice = $locked->invoice_id
                ? Invoice::whereKey($locked->invoice_id)->lockForUpdate()->first()
                : null;
            $locked->update(['status'=>'refunded']);
            if ($invoice && $invoice->balance() > 0 && $invoice->status === 'paid') {
                $invoice->update(['status'=>'unpaid','paid_at'=>null,'payment_method'=>null]);
            }
            if ($invoice?->member) {
                app(NotificationService::class)->queue(
                    $invoice->member, 'pengembalian_bayar',
                    "Halo {$invoice->member->name}, pembayaran invoice {$invoice->number} sebesar Rp"
                        .number_format($locked->amount, 0, ',', '.').' sudah dikembalikan.',
                    'refund:'.$locked->reference
                );
            }
            return $locked->refresh();
        });
    }
    private function syncInvoice(Invoice $invoice, string $method): void {
        if ($invoice->balance() === 0) {
            $invoice->update(['status'=>'paid','paid_at'=>now(),'payment_method'=>$method]);
        }
    }
    private function queueReceipt(Invoice $invoice, Payment $payment): void {
        $member = $invoice->member;
        if (! $member) { return; }
        $sisa = $invoice->balance();
        $text = $sisa === 0
            ? "Halo {$member->name}, invoice {$invoice->number} sudah lunas. Terima kasih."
            : "Halo {$member->name}, pembayaran invoice {$invoice->number} diterima. Sisa Rp".number_format($sisa,0,',','.').'.';
        app(NotificationService::class)->queue($member, 'bukti_bayar', $text, 'bukti-bayar:'.$payment->reference);
    }
}
