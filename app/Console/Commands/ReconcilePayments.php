<?php
namespace App\Console\Commands;
use App\Models\PaymentAttempt;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Throwable;
/**
 * Rekonsiliasi percobaan bayar yang masih menunggu dengan status resmi
 * di Midtrans, untuk berjaga bila notifikasi tidak sampai ke server.
 */
class ReconcilePayments extends Command {
    protected $signature = 'gym:cek-pembayaran {order_id? : Order tertentu, kosongkan untuk semua yang menunggu}';
    protected $description = 'Cek status percobaan bayar online ke Midtrans dan terapkan hasilnya';
    public function handle(MidtransService $midtrans): int {
        if (! $midtrans->configured()) {
            $this->error('Midtrans belum dikonfigurasi, isi MIDTRANS_SERVER_KEY di .env.');
            return self::FAILURE;
        }
        $query = PaymentAttempt::query()->oldest('id');
        if ($orderId = $this->argument('order_id')) {
            $query->where('order_id', $orderId);
        } else {
            $query->pending();
        }
        $attempts = $query->limit(100)->get();
        if ($attempts->isEmpty()) {
            $this->info('Tidak ada percobaan bayar yang perlu dicek.');
            return self::SUCCESS;
        }
        $settled = 0;
        foreach ($attempts as $attempt) {
            try {
                $payload = $midtrans->fetchStatus($attempt);
            } catch (Throwable $e) {
                $this->warn($attempt->order_id.': '.$e->getMessage());
                continue;
            }
            try {
                $attempt = $midtrans->applyResult($attempt, $payload);
            } catch (Throwable $e) {
                $this->warn($attempt->order_id.': '.$e->getMessage());
                continue;
            }
            if ($attempt->status === 'settled') { $settled++; }
            $this->line($attempt->order_id.' -> '.$attempt->statusLabel());
        }
        $this->info($attempts->count().' percobaan dicek, '.$settled.' lunas.');
        return self::SUCCESS;
    }
}
