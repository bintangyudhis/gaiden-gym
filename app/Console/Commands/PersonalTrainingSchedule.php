<?php

namespace App\Console\Commands;

use App\Models\PersonalTrainingSession;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PersonalTrainingSchedule extends Command
{
    protected $signature = 'gym:jadwal-pt {--tanggal= : Tanggal format YYYY-MM-DD, kosong berarti hari ini}';

    protected $description = 'Tampilkan jadwal sesi personal training satu hari';

    public function handle(): int
    {
        $option = $this->option('tanggal');
        if ($option && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $option)) {
            $this->error('Format --tanggal harus YYYY-MM-DD, contoh 2026-12-24.');

            return self::FAILURE;
        }
        $date = $option ? Carbon::parse((string) $option) : now();
        $sessions = PersonalTrainingSession::query()
            ->with(['member:id,name,phone', 'trainer:id,name'])
            ->whereDate('scheduled_at', $date->toDateString())
            ->orderBy('scheduled_at')->get();
        $this->info('Jadwal personal training '.$date->toDateString());
        if ($sessions->isEmpty()) {
            $this->line('Tidak ada sesi pada tanggal itu.');

            return self::SUCCESS;
        }
        foreach ($sessions as $session) {
            $this->line(sprintf(
                '%s-%s %s dengan %s (%s) %s',
                $session->scheduled_at->format('H:i'),
                $session->endsAt()->format('H:i'),
                $session->member->name,
                $session->trainer->name,
                $session->statusLabel(),
                $session->focus ?? '',
            ));
        }

        return self::SUCCESS;
    }
}
