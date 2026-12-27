<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ExportInvoices extends Command
{
    protected $signature = 'gym:ekspor-invoice {--bulan= : Bulan format YYYY-MM, kosong berarti semua} {--file= : Path berkas CSV tujuan}';

    protected $description = 'Ekspor invoice ke CSV untuk pembukuan';

    public function handle(): int
    {
        $option = $this->option('bulan');
        if ($option && ! preg_match('/^\d{4}-\d{2}$/', (string) $option)) {
            $this->error('Format --bulan harus YYYY-MM, contoh 2026-12.');

            return self::FAILURE;
        }
        $file = (string) ($this->option('file') ?: storage_path('app/invoice-'.($option ?: 'semua').'.csv'));
        $handle = fopen($file, 'w');
        if ($handle === false) {
            $this->error('Tidak bisa menulis ke '.$file);

            return self::FAILURE;
        }

        fputcsv($handle, ['nomor', 'member', 'kode_member', 'jumlah', 'status', 'jatuh_tempo', 'dibayar_pada', 'metode']);
        $query = Invoice::query()->with('member:id,name,member_code')->orderBy('id');
        if ($option) {
            $month = Carbon::createFromFormat('Y-m', (string) $option);
            $query->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
        }
        $count = 0;
        $query->chunk(500, function ($invoices) use ($handle, &$count) {
            foreach ($invoices as $invoice) {
                fputcsv($handle, [
                    $invoice->number,
                    self::amanCsv($invoice->member?->name),
                    $invoice->member?->member_code,
                    $invoice->amount,
                    $invoice->status,
                    $invoice->due_date?->toDateString(),
                    $invoice->paid_at?->toDateTimeString(),
                    $invoice->payment_method,
                ]);
                $count++;
            }
        });
        fclose($handle);
        $this->info($count.' invoice diekspor ke '.$file);

        return self::SUCCESS;
    }

    /**
     * Nama yang diawali = + - @ atau tab bisa dibaca aplikasi
     * spreadsheet sebagai formula, jadi diberi awalan kutip tunggal.
     */
    private static function amanCsv(?string $value): ?string
    {
        if ($value !== null && $value !== '' && str_contains("=+-@\t\r", $value[0])) {
            return "'".$value;
        }

        return $value;
    }
}
