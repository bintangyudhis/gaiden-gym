<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;

class OverdueInvoices extends Command
{
    protected $signature = 'gym:tunggakan {--hari=1 : Hanya yang terlambat minimal sekian hari}';

    protected $description = 'Tampilkan invoice lewat jatuh tempo untuk ditagih admin';

    public function handle(ReportService $service): int
    {
        $days = (int) $this->option('hari');
        if ($days < 1) {
            $this->error('Opsi --hari harus 1 atau lebih.');

            return self::FAILURE;
        }

        $rows = $service->overdueInvoices($days);
        if ($rows->isEmpty()) {
            $this->info('Tidak ada invoice lewat jatuh tempo.');

            return self::SUCCESS;
        }

        foreach ($rows as $invoice) {
            $this->line(sprintf(
                '%s %s (%s) %s Rp%s jatuh tempo %s, terlambat %d hari',
                $invoice->member->member_code ?? '-',
                $invoice->member->name,
                $invoice->member->phone ?? 'tanpa telepon',
                $invoice->number,
                number_format($invoice->amount, 0, ',', '.'),
                $invoice->due_date->toDateString(),
                $invoice->daysOverdue(),
            ));
        }
        $this->info(sprintf(
            '%d invoice lewat jatuh tempo, total Rp%s.',
            $rows->count(),
            number_format((int) $rows->sum('amount'), 0, ',', '.'),
        ));

        return self::SUCCESS;
    }
}
