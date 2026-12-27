<?php

namespace App\Services;

use App\Models\ClosureDay;
use App\Models\Member;
use App\Models\PersonalTrainingSession;
use App\Models\Trainer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PersonalTrainingService
{
    /**
     * Booking sesi personal training. Jadwal trainer dan jadwal member
     * sama sama tidak boleh bentrok dengan sesi terjadwal lain.
     */
    public function book(Member $member, Trainer $trainer, string $scheduledAt, int $durationMinutes = 60, ?string $focus = null): PersonalTrainingSession
    {
        if (! $trainer->is_active) {
            throw new InvalidArgumentException('Trainer tidak aktif.');
        }
        if ($member->status !== 'active') {
            throw new InvalidArgumentException('Member tidak aktif.');
        }
        $start = Carbon::parse($scheduledAt);
        if ($start->gt(now()->addDays(60))) {
            throw new InvalidArgumentException('Sesi hanya bisa dibooking untuk 60 hari ke depan.');
        }
        if (! $member->membershipOn($start)) {
            throw new InvalidArgumentException('Membership member tidak mencakup tanggal sesi itu.');
        }
        if ($start->isPast()) {
            throw new InvalidArgumentException('Waktu sesi sudah lewat.');
        }
        if ($closure = ClosureDay::onDate($start)) {
            throw new InvalidArgumentException('Gym tutup pada tanggal itu: '.$closure->name.'.');
        }
        if ($durationMinutes < 15 || $durationMinutes > 180) {
            throw new InvalidArgumentException('Durasi sesi harus antara 15 dan 180 menit.');
        }
        $end = $start->copy()->addMinutes($durationMinutes);

        // Kunci baris trainer dan member supaya dua booking bersamaan
        // tidak sama sama lolos dari cek bentrok.
        return DB::transaction(function () use ($member, $trainer, $start, $end, $durationMinutes, $focus) {
            Trainer::whereKey($trainer->id)->lockForUpdate()->firstOrFail();
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            if ($this->overlaps('trainer_id', $trainer->id, $start, $end)) {
                throw new InvalidArgumentException('Trainer sudah ada sesi pada waktu itu.');
            }
            if ($this->overlaps('member_id', $member->id, $start, $end)) {
                throw new InvalidArgumentException('Member sudah ada sesi pada waktu itu.');
            }

            return PersonalTrainingSession::create([
                'member_id' => $member->id,
                'trainer_id' => $trainer->id,
                'scheduled_at' => $start,
                'duration_minutes' => $durationMinutes,
                'status' => 'scheduled',
                'focus' => $focus,
            ]);
        });
    }

    public function cancel(PersonalTrainingSession $session): PersonalTrainingSession
    {
        if ($session->status !== 'scheduled') {
            throw new InvalidArgumentException('Sesi ini sudah tidak terjadwal.');
        }
        if ($session->scheduled_at->isPast()) {
            throw new InvalidArgumentException('Sesi yang sudah lewat tidak bisa dibatalkan.');
        }
        $session->update(['status' => 'cancelled']);

        return $session->refresh();
    }

    /** Tandai hasil sesi sesudah waktunya berjalan: completed atau no_show. */
    public function markResult(PersonalTrainingSession $session, bool $completed): PersonalTrainingSession
    {
        if ($session->status !== 'scheduled') {
            throw new InvalidArgumentException('Sesi ini sudah tidak terjadwal.');
        }
        if ($session->scheduled_at->isFuture()) {
            throw new InvalidArgumentException('Sesinya belum berjalan.');
        }
        $session->update(['status' => $completed ? 'completed' : 'no_show']);

        return $session->refresh();
    }

    private function overlaps(string $column, int $id, Carbon $start, Carbon $end): bool
    {
        // Ambil sesi terjadwal di sekitar jendela waktu lalu cek tumpang
        // tindih persisnya, karena durasi tiap sesi bisa berbeda.
        return PersonalTrainingSession::query()
            ->where($column, $id)
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_at', [$start->copy()->subMinutes(180), $end])
            ->get()
            ->contains(fn (PersonalTrainingSession $s) => $s->scheduled_at->lt($end) && $s->endsAt()->gt($start));
    }
}
