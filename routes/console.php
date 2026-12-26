<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('gym:cek-membership')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('gym:pengingat-membership')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('gym:pengingat-pt')->dailyAt('08:05')->withoutOverlapping();
Schedule::command('gym:perawatan-alat')->weeklyOn(1, '07:30')->withoutOverlapping();
Schedule::command('gym:kirim-notifikasi')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('gym:cek-pembayaran')->hourly()->withoutOverlapping();
