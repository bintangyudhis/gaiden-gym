<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\ClosureDay;
use App\Models\Equipment;
use App\Models\ClassBooking;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Membership;
use App\Models\BodyMeasurement;
use App\Models\Payment;
use App\Models\PersonalTrainingSession;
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
        $months = max(1, $months);
        $from = now()->startOfMonth()->subMonths($months - 1);
        // Satu query untuk semua bulan, pengelompokan di PHP supaya
        // tidak bergantung fungsi tanggal khas SQLite atau MySQL.
        $paid = Invoice::query()->where('status', 'paid')
            ->whereBetween('paid_at', [$from, now()->endOfMonth()])
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (Invoice $i) => $i->paid_at->format('Y-m'));
        $rows = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonths($i);
            $group = $paid->get($start->format('Y-m'), collect());
            $rows[] = [
                'month' => $start->format('Y-m'),
                'label' => $start->translatedFormat('M Y'),
                'total' => (int) $group->sum('amount'),
                'count' => $group->count(),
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

    /** Ringkasan operasional satu bulan untuk laporan pemilik. */
    public function monthlySummary(?Carbon $month = null): array
    {
        $month ??= now();
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();
        $attended = ClassBooking::query()->where('status', 'attended')
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->count();
        $noShow = ClassBooking::query()->where('status', 'no_show')
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->count();

        return [
            'month' => $month->format('Y-m'),
            'revenue' => (int) Invoice::query()->where('status', 'paid')
                ->whereBetween('paid_at', [$from, $to])->sum('amount'),
            // Total tunggakan adalah sisa bayar, bukan nilai invoice
            // penuh, cicilan yang sudah masuk tidak ditagih lagi.
            'unpaid_total' => max(0, (int) Invoice::query()->where('status', 'unpaid')->sum('amount')
                - (int) Payment::query()->confirmed()
                    ->whereHas('invoice', fn ($q) => $q->where('status', 'unpaid'))
                    ->sum('amount')),
            'unpaid_count' => Invoice::query()->where('status', 'unpaid')->count(),
            'overdue_total' => (int) Invoice::query()->overdue()->sum('amount'),
            'overdue_count' => Invoice::query()->overdue()->count(),
            'new_members' => Member::query()->whereBetween('joined_at', [$from->toDateString(), $to->toDateString()])->count(),
            'active_memberships' => Membership::query()->where('status', 'active')
                ->whereDate('starts_at', '<=', now()->toDateString())
                ->whereDate('ends_at', '>=', now()->toDateString())->count(),
            'check_ins' => CheckIn::query()->whereBetween('checked_in_at', [$from, $to])->count(),
            'class_attended' => $attended,
            'class_no_show' => $noShow,
            'attendance_rate' => ($attended + $noShow) > 0
                ? round($attended / ($attended + $noShow) * 100, 1)
                : null,
            'body_measurements' => BodyMeasurement::query()
                ->whereBetween('measured_on', [$from->toDateString(), $to->toDateString()])->count(),
            'pt_completed' => PersonalTrainingSession::query()->where('status', 'completed')
                ->whereBetween('scheduled_at', [$from, $to])->count(),
            'pt_no_show' => PersonalTrainingSession::query()->where('status', 'no_show')
                ->whereBetween('scheduled_at', [$from, $to])->count(),
            'equipment_broken' => Equipment::query()->where('status', 'broken')->count(),
            'equipment_maintenance' => Equipment::query()->where('status', 'maintenance')->count(),
            'equipment_due' => Equipment::query()->where('status', '!=', 'retired')->get()
                ->filter(fn (Equipment $e) => $e->isMaintenanceDue())->count(),
            'closure_days' => ClosureDay::query()
                ->whereBetween('closed_on', [$from->toDateString(), $to->toDateString()])->count(),
        ];
    }

    /** Total pembayaran terkonfirmasi satu bulan menurut metode. */
    public function paymentsByMethod(?Carbon $month = null): array {
        $month ??= now();
        return Payment::query()->confirmed()
            ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->selectRaw('method, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('method')->orderByDesc('total')->get()
            ->map(fn ($row)=>['method'=>$row->method,'total'=>(int)$row->total,'count'=>(int)$row->count])
            ->all();
    }

    /**
     * Invoice lewat jatuh tempo, yang paling lama terlambat duluan.
     * Batas hari dipakai admin untuk menagih yang sudah cukup lama saja.
     */
    public function overdueInvoices(int $minDaysOverdue = 1)
    {
        return Invoice::query()->overdue()
            ->whereDate('due_date', '<=', now()->subDays(max(1, $minDaysOverdue))->toDateString())
            ->with('member:id,name,phone,member_code')
            ->orderBy('due_date')
            ->get();
    }
}
