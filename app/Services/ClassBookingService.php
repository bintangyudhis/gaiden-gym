<?php

namespace App\Services;

use App\Models\ClassBooking;
use App\Models\ClosureDay;
use App\Models\GymClass;
use App\Models\Member;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ClassBookingService
{
    public function book(Member $member, GymClass $class, string $date, bool $allowWaitlist = false): ClassBooking
    {
        if (! $class->is_active) {
            throw new InvalidArgumentException('Kelas tidak aktif.');
        }
        $day = Carbon::parse($date);
        if ($day->isPast() && ! $day->isToday()) {
            throw new InvalidArgumentException('Tanggal booking sudah lewat.');
        }
        if ($closure = ClosureDay::onDate($day)) {
            throw new InvalidArgumentException('Gym tutup pada tanggal itu: '.$closure->name.'.');
        }
        if ((int) $day->isoFormat('E') !== $class->day_of_week) {
            throw new InvalidArgumentException('Kelas tidak ada pada hari itu.');
        }
        if ($day->isToday() && now()->format('H:i:s') >= (string) $class->starts_at) {
            throw new InvalidArgumentException('Kelas hari ini sudah mulai atau selesai.');
        }
        if ($member->status !== 'active') {
            throw new InvalidArgumentException('Member tidak aktif.');
        }
        if ($day->gt(now()->addDays(60)->startOfDay())) {
            throw new InvalidArgumentException('Booking hanya bisa untuk 60 hari ke depan.');
        }
        if (! $member->membershipOn($day)) {
            throw new InvalidArgumentException('Membership member tidak mencakup tanggal booking itu.');
        }
        // Kunci baris kelas supaya dua booking bersamaan tidak
        // sama sama lolos melewati kapasitas.
        return DB::transaction(function () use ($member, $class, $date, $allowWaitlist) {
            $locked = GymClass::whereKey($class->id)->lockForUpdate()->firstOrFail();
            $existing = ClassBooking::query()
                ->where('member_id', $member->id)
                ->where('gym_class_id', $locked->id)
                ->whereDate('booking_date', $date)
                ->lockForUpdate()
                ->first();
            if ($existing && in_array($existing->status, ['booked', 'waitlisted'], true)) {
                // Booking ulang tidak mengubah status, kursi dan
                // urutan antrean yang sudah dipegang tetap aman.
                return $existing;
            }
            if ($existing && in_array($existing->status, ['attended', 'no_show'], true)) {
                throw new InvalidArgumentException('Kehadiran kelas ini sudah dicatat.');
            }
            $taken = ClassBooking::query()
                ->where('gym_class_id', $locked->id)
                ->whereDate('booking_date', $date)
                ->where('status', 'booked')
                ->count();
            if ($taken >= $locked->capacity && ! $allowWaitlist) {
                throw new InvalidArgumentException('Kelas sudah penuh.');
            }
            $status = $taken >= $locked->capacity ? 'waitlisted' : 'booked';

            // Cap antrean dibuat selalu naik supaya urutan tetap
            // benar walau dua booking masuk di detik yang sama.
            $waitlistedAt = null;
            if ($status === 'waitlisted') {
                $latest = ClassBooking::query()
                    ->where('gym_class_id', $locked->id)
                    ->whereDate('booking_date', $date)
                    ->where('status', 'waitlisted')
                    ->max('waitlisted_at');
                $waitlistedAt = $latest && Carbon::parse($latest)->gte(now()->startOfSecond())
                    ? Carbon::parse($latest)->addSecond()
                    : now()->startOfSecond();
            }
            $attributes = [
                'status' => $status,
                'waitlisted_at' => $waitlistedAt,
            ];
            if ($existing) {
                $existing->update($attributes);

                return $existing->refresh();
            }

            return ClassBooking::create($attributes + [
                'member_id' => $member->id,
                'gym_class_id' => $locked->id,
                'booking_date' => $date,
            ]);
        });
    }

    /** Tandai kehadiran sesudah kelas berjalan: attended atau no_show. */
    public function markAttendance(ClassBooking $booking, bool $attended): ClassBooking
    {
        if ($booking->status !== 'booked') {
            throw new InvalidArgumentException('Hanya booking aktif yang bisa ditandai kehadirannya.');
        }
        if ($booking->booking_date->isFuture()) {
            throw new InvalidArgumentException('Kelasnya belum berjalan.');
        }
        $booking->update(['status' => $attended ? 'attended' : 'no_show']);

        return $booking->refresh();
    }

    public function cancel(ClassBooking $booking): ClassBooking
    {
        if (! in_array($booking->status, ['booked', 'waitlisted'], true)) {
            throw new InvalidArgumentException('Booking ini sudah tidak aktif.');
        }
        if ($booking->booking_date->isPast() && ! $booking->booking_date->isToday()) {
            throw new InvalidArgumentException('Booking yang sudah lewat tidak bisa dibatalkan.');
        }
        $wasBooked = $booking->status === 'booked';
        $booking->update(['status' => 'cancelled']);
        if ($wasBooked) {
            $this->promoteWaitlist($booking->gym_class_id, $booking->booking_date->toDateString());
        }

        return $booking->refresh();
    }

    /** Naikkan antrean paling depan jadi booked saat ada kursi kosong. */
    public function promoteWaitlist(int $gymClassId, string $date): ?ClassBooking
    {
        $class = GymClass::find($gymClassId);
        if (! $class || $class->seatsLeftOn($date) < 1) {
            return null;
        }
        $next = ClassBooking::query()
            ->where('gym_class_id', $gymClassId)
            ->whereDate('booking_date', $date)
            ->where('status', 'waitlisted')
            ->orderByRaw('waitlisted_at IS NULL, waitlisted_at, id')
            ->first();
        if (! $next) {
            return null;
        }
        $next->update(['status' => 'booked', 'waitlisted_at' => null]);

        return $next->refresh();
    }

    /** Urutan antrean booking waitlisted, 1 untuk yang paling depan. */
    public function waitlistPosition(ClassBooking $booking): ?int
    {
        if ($booking->status !== 'waitlisted') {
            return null;
        }

        return ClassBooking::query()
            ->where('gym_class_id', $booking->gym_class_id)
            ->whereDate('booking_date', $booking->booking_date->toDateString())
            ->where('status', 'waitlisted')
            ->where(fn ($q) => $q
                ->where('waitlisted_at', '<', $booking->waitlisted_at ?? now())
                ->orWhere(fn ($q2) => $q2
                    ->where('waitlisted_at', $booking->waitlisted_at)
                    ->where('id', '<=', $booking->id)))
            ->count();
    }

    /**
     * Posisi antrean banyak booking sekaligus dalam satu query,
     * untuk daftar booking member.
     *
     * @param  iterable<ClassBooking>  $bookings
     * @return array<int, int|null> id booking => posisi antrean
     */
    public function waitlistPositions(iterable $bookings): array
    {
        $waitlisted = collect($bookings)->filter(fn (ClassBooking $b) => $b->status === 'waitlisted');
        if ($waitlisted->isEmpty()) {
            return collect($bookings)->mapWithKeys(fn (ClassBooking $b) => [$b->id => null])->all();
        }
        $queue = ClassBooking::query()
            ->whereIn('gym_class_id', $waitlisted->pluck('gym_class_id')->unique())
            ->whereIn('booking_date', $waitlisted->map(fn (ClassBooking $b) => $b->booking_date->toDateString())->unique())
            ->where('status', 'waitlisted')
            ->orderByRaw('waitlisted_at IS NULL, waitlisted_at, id')
            ->get(['id', 'gym_class_id', 'booking_date']);
        $positions = [];
        $counters = [];
        foreach ($queue as $row) {
            $key = $row->gym_class_id.'|'.$row->booking_date->toDateString();
            $counters[$key] = ($counters[$key] ?? 0) + 1;
            $positions[$row->id] = $counters[$key];
        }

        return collect($bookings)
            ->mapWithKeys(fn (ClassBooking $b) => [$b->id => $positions[$b->id] ?? null])
            ->all();
    }
}
