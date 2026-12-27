<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\ClosureDay;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CheckInService
{
    public function checkIn(Member $member, string $method = 'manual'): CheckIn
    {
        if ($closure = ClosureDay::onDate(now())) {
            throw new InvalidArgumentException('Gym tutup hari ini: '.$closure->name.'.');
        }
        if ($member->status !== 'active') {
            throw new InvalidArgumentException('Member tidak aktif.');
        }
        if (! $member->activeMembership()) {
            throw new InvalidArgumentException('Membership member sudah berakhir atau belum ada.');
        }
        return DB::transaction(function () use ($member, $method) {
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            // Check-in kemarin yang lupa check-out ditutup di akhir
            // harinya, supaya tidak menggantung terbuka selamanya.
            CheckIn::query()
                ->where('member_id', $member->id)
                ->whereNull('checked_out_at')
                ->whereDate('checked_in_at', '<', now()->toDateString())
                ->get()
                ->each(fn (CheckIn $stale) => $stale->update([
                    'checked_out_at' => $stale->checked_in_at->copy()->endOfDay(),
                ]));
            $open = CheckIn::query()
                ->where('member_id', $member->id)
                ->whereNull('checked_out_at')
                ->whereDate('checked_in_at', now()->toDateString())
                ->first();
            if ($open) {
                throw new InvalidArgumentException('Member sudah check-in dan belum check-out.');
            }

            return CheckIn::create([
                'member_id' => $member->id,
                'checked_in_at' => now(),
                'method' => $method,
            ]);
        });
    }

    public function checkInByCode(string $code): CheckIn
    {
        $member = Member::query()->where('member_code', strtoupper(trim($code)))->first();
        if (! $member) {
            throw new InvalidArgumentException('Kode member tidak ditemukan.');
        }

        return $this->checkIn($member, 'kode');
    }

    public function checkOut(Member $member): CheckIn
    {
        $open = CheckIn::query()
            ->where('member_id', $member->id)
            ->whereNull('checked_out_at')
            ->latest('checked_in_at')
            ->first();
        if (! $open) {
            throw new InvalidArgumentException('Tidak ada check-in terbuka untuk member ini.');
        }
        $open->update(['checked_out_at' => now()]);

        return $open->refresh();
    }
}
