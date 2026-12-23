<?php
namespace App\Console\Commands;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Console\Command;
use InvalidArgumentException;
class RecordPayment extends Command {
    protected $signature = 'gym:catat-pembayaran {nomor : Nomor invoice} {jumlah : Jumlah rupiah} {--metode=transfer} {--referensi=}';
    protected $description = 'Catat pembayaran manual atau cicilan untuk satu invoice';
    public function handle(PaymentService $service): int {
        $invoice = Invoice::where('number', $this->argument('nomor'))->first();
        if (! $invoice) { $this->error('Invoice tidak ditemukan.'); return self::FAILURE; }
        try {
            $payment = $service->record($invoice, (int) $this->argument('jumlah'),
                (string) $this->option('metode'), $this->option('referensi') ?: null);
        } catch (InvalidArgumentException $e) { $this->error($e->getMessage()); return self::FAILURE; }
        $this->info(sprintf('Pembayaran %s tercatat. Sisa invoice Rp%s.',
            $payment->reference, number_format($invoice->refresh()->balance(),0,',','.')));
        return self::SUCCESS;
    }
}
