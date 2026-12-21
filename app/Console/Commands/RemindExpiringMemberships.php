<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

class RemindExpiringMemberships extends Command
{
    protected $signature = 'gym:pengingat-membership {--hari=7}';

    protected $description = 'Tampilkan membership yang akan berakhir untuk dihubungi admin';

    public function handle(MembershipService $service): int
    {
        $rows = $service->expiringWithin((int) $this->option('hari'));
        if ($rows->isEmpty()) {
            $this->info('Tidak ada membership yang akan berakhir.');

            return self::SUCCESS;
        }
        foreach ($rows as $membership) {
            $this->line(sprintf(
                '%s %s (%s) paket %s berakhir %s, sisa %d hari',
                $membership->member->member_code ?? '-',
                $membership->member->name,
                $membership->member->phone ?? 'tanpa telepon',
                $membership->membershipPackage->name,
                $membership->ends_at->toDateString(),
                $membership->daysRemaining(),
            ));
        }
        $this->info($rows->count().' membership perlu pengingat.');

        return self::SUCCESS;
    }
}
