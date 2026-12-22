<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Carbon;

class ReportService
{
    /**
     * Pendapatan invoice lunas per bulan untuk N bulan terakhir,
     * termasuk bulan tanpa pendapatan supaya grafik tidak bolong.
     *
     * @return array<int, array{month: string, label: string, total: int, count: int}>
     */
    public function monthlyRevenue(int $months = 6): array
    {
        $rows = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonths($i);
            $query = Invoice::query()->where('status', 'paid')
                ->whereBetween('paid_at', [$start, $start->copy()->endOfMonth()]);
            $rows[] = [
                'month' => $start->format('Y-m'),
                'label' => $start->translatedFormat('M Y'),
                'total' => (int) (clone $query)->sum('amount'),
                'count' => (clone $query)->count(),
            ];
        }

        return $rows;
    }

    /** Pendapatan lunas satu bulan menurut metode pembayaran. */
    public function revenueByPaymentMethod(?Carbon $month = null): array
    {
        $month ??= now();

        return Invoice::query()->where('status', 'paid')
            ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->selectRaw('payment_method, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'payment_method' => $row->payment_method ?? 'tidak dicatat',
                'total' => (int) $row->total,
                'count' => (int) $row->count,
            ])
            ->all();
    }
}
