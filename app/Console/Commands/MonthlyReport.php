<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class MonthlyReport extends Command
{
    protected $signature = 'gym:laporan {--bulan= : Bulan format YYYY-MM, kosong berarti bulan ini}';

    protected $description = 'Tampilkan laporan pendapatan dan operasional gym satu bulan';

    public function handle(ReportService $service): int
    {
        $option = $this->option('bulan');
        if ($option && ! preg_match('/^\d{4}-\d{2}$/', (string) $option)) {
            $this->error('Format --bulan harus YYYY-MM, contoh 2026-12.');

            return self::FAILURE;
        }
        $month = $option ? Carbon::createFromFormat('Y-m', (string) $option) : now();
        $summary = $service->monthlySummary($month);

        $this->info('Laporan Gaiden Gym '.$summary['month']);
        $this->line('Pendapatan lunas: Rp'.number_format($summary['revenue'], 0, ',', '.'));
        foreach ($service->revenueByPaymentMethod($month) as $row) {
            $this->line(sprintf('  %s: Rp%s (%d invoice)', $row['payment_method'], number_format($row['total'], 0, ',', '.'), $row['count']));
        }
        foreach ($service->paymentsByMethod($month) as $row) {
            $this->line(sprintf('  pembayaran %s: Rp%s (%d transaksi)', $row['method'], number_format($row['total'], 0, ',', '.'), $row['count']));
        }
        $this->line(sprintf('Tunggakan: Rp%s dari %d invoice', number_format($summary['unpaid_total'], 0, ',', '.'), $summary['unpaid_count']));
        $this->line(sprintf('Lewat jatuh tempo: Rp%s dari %d invoice', number_format($summary['overdue_total'], 0, ',', '.'), $summary['overdue_count']));
        $this->line('Member baru: '.$summary['new_members']);
        $this->line('Membership aktif: '.$summary['active_memberships']);
        $this->line('Check-in: '.$summary['check_ins']);
        $this->line('Kehadiran kelas: '.($summary['attendance_rate'] === null ? 'belum ada data' : $summary['attendance_rate'].'%'));
        $this->line('Pengukuran badan tercatat: '.$summary['body_measurements']);
        $this->line(sprintf('Sesi personal training selesai: %d, tidak hadir: %d', $summary['pt_completed'], $summary['pt_no_show']));
        $this->line(sprintf('Alat rusak: %d, sedang dirawat: %d, perawatan jatuh tempo: %d', $summary['equipment_broken'], $summary['equipment_maintenance'], $summary['equipment_due']));
        $this->line('Hari libur bulan ini: '.$summary['closure_days']);

        return self::SUCCESS;
    }
}
