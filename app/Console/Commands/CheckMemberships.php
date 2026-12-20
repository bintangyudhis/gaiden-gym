<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

class CheckMemberships extends Command
{
    protected $signature = 'gym:cek-membership';

    protected $description = 'Tandai membership yang sudah lewat tanggal akhir sebagai expired';

    public function handle(MembershipService $service): int
    {
        $count = $service->expireOverdue();
        $this->info("{$count} membership ditandai expired.");

        return self::SUCCESS;
    }
}
