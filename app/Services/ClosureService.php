<?php

namespace App\Services;

use App\Models\ClassBooking;
use App\Models\ClosureDay;
use App\Models\PersonalTrainingSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ClosureService
{
    /**
     * Tetapkan hari libur. Booking kelas dan sesi personal training
     * pada tanggal itu dibatalkan supaya member tidak datang sia sia.
     *
     * @return array{closure: ClosureDay, bookings_cancelled: int, pt_cancelled: int}
     */
    public function close(string $date, string $name, ?string $note = null): array
    {
        $day = Carbon::parse($date)->startOfDay();
        if ($day->isPast() && ! $day->isToday()) {
            throw new InvalidArgumentException('Hari libur tidak bisa ditetapkan untuk tanggal yang sudah lewat.');
        }
        if (trim($name) === '') {
            throw new InvalidArgumentException('Nama hari libur wajib diisi.');
        }

        return DB::transaction(function () use ($day, $name, $note) {
            $closure = ClosureDay::updateOrCreate(
                ['closed_on' => $day->toDateString()],
                ['name' => trim($name), 'note' => $note],
            );
            $bookings = ClassBooking::query()
                ->whereDate('booking_date', $day->toDateString())
                ->whereIn('status', ['booked', 'waitlisted'])
                ->update(['status' => 'cancelled']);
            $pt = PersonalTrainingSession::query()
                ->whereDate('scheduled_at', $day->toDateString())
                ->where('status', 'scheduled')
                ->update(['status' => 'cancelled']);

            return ['closure' => $closure, 'bookings_cancelled' => $bookings, 'pt_cancelled' => $pt];
        });
    }

    /** Batalkan hari libur yang belum lewat. Booking yang sudah dibatalkan tidak hidup lagi. */
    public function reopen(ClosureDay $closure): void
    {
        if ($closure->closed_on->isPast() && ! $closure->closed_on->isToday()) {
            throw new InvalidArgumentException('Hari libur yang sudah lewat tidak bisa diubah.');
        }
        $closure->delete();
    }
}
