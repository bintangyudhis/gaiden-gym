<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Services\MeasurementService;
use Illuminate\Console\Command;

class MemberProgress extends Command
{
    protected $signature = 'gym:progres-member {kode : Kode member, contoh GG-000001}';

    protected $description = 'Tampilkan progres pengukuran badan satu member';

    public function handle(MeasurementService $service): int
    {
        $member = Member::where('member_code', $this->argument('kode'))->first();
        if (! $member) {
            $this->error('Member dengan kode itu tidak ditemukan.');

            return self::FAILURE;
        }
        $progress = $service->progress($member);
        $this->info(sprintf('Progres %s (%s)', $member->name, $member->member_code));
        if ($progress['count'] === 0) {
            $this->line('Belum ada catatan pengukuran badan.');

            return self::SUCCESS;
        }
        $this->line(sprintf('Catatan: %d kali, %s sampai %s', $progress['count'], $progress['first_on'], $progress['latest_on']));
        $this->line(sprintf('Perubahan berat: %s kg', $progress['weight_change_kg']));
        $this->line('BMI terakhir: '.($progress['latest_bmi'] === null
            ? 'tinggi badan belum dicatat'
            : $progress['latest_bmi'].' ('.$progress['latest_bmi_label'].')'));

        return self::SUCCESS;
    }
}
