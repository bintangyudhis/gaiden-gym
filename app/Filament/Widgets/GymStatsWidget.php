<?php

namespace App\Filament\Widgets;

use App\Models\CheckIn;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Membership;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GymStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Member aktif', (string) Member::query()->where('status', 'active')->count()),
            Stat::make('Membership aktif', (string) Membership::query()
                ->where('status', 'active')
                ->whereDate('ends_at', '>=', now()->toDateString())
                ->count()),
            Stat::make('Check-in hari ini', (string) CheckIn::query()
                ->whereDate('checked_in_at', now()->toDateString())
                ->count()),
            Stat::make('Invoice belum dibayar', (string) Invoice::query()->where('status', 'unpaid')->count()),
            Stat::make('Lewat jatuh tempo', (string) Invoice::query()->overdue()->count()),
            Stat::make('Berakhir 7 hari lagi', (string) Membership::query()->expiringWithin(7)->count()),
            Stat::make('Pendapatan bulan ini', 'Rp'.number_format(
                (int) Invoice::query()->where('status', 'paid')
                    ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('amount'), 0, ',', '.')),
            Stat::make('Total tunggakan', 'Rp'.number_format(
                (int) Invoice::query()->where('status', 'unpaid')->sum('amount'), 0, ',', '.')),
            Stat::make('Member baru bulan ini', (string) Member::query()
                ->whereBetween('joined_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->count()),
            Stat::make('Daftar tunggu kelas', (string) ClassBooking::query()
                ->where('status', 'waitlisted')
                ->whereDate('booking_date', '>=', now()->toDateString())
                ->count()),
            Stat::make('Enquiry baru', (string) Enquiry::query()->where('status', 'new')->count()),
        ];
    }
}
