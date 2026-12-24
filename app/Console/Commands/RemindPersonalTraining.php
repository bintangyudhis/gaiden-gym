<?php

namespace App\Console\Commands;

use App\Models\PersonalTrainingSession;
use Illuminate\Console\Command;

class RemindPersonalTraining extends Command
{
    protected $signature = 'gym:pengingat-pt';

    protected $description = 'Tampilkan sesi personal training besok untuk diingatkan ke member';

    public function handle(): int
    {
        $sessions = PersonalTrainingSession::query()
            ->with(['member:id,name,phone', 'trainer:id,name'])
            ->where('status', 'scheduled')
            ->whereDate('scheduled_at', now()->addDay()->toDateString())
            ->orderBy('scheduled_at')->get();
        $this->info('Pengingat sesi personal training besok '.now()->addDay()->toDateString());
        if ($sessions->isEmpty()) {
            $this->line('Tidak ada sesi terjadwal besok.');

            return self::SUCCESS;
        }
        foreach ($sessions as $session) {
            $this->line(sprintf(
                '%s %s (%s) dengan %s',
                $session->scheduled_at->format('H:i'),
                $session->member->name,
                $session->member->phone ?? 'tanpa nomor',
                $session->trainer->name,
            ));
        }

        return self::SUCCESS;
    }
}
