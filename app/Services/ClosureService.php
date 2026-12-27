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
            // Member yang jadwalnya batal dikabari, bukan dibiarkan
            // datang dan baru tahu di depan pintu.
            $affected = ClassBooking::query()
                ->whereDate('booking_date', $day->toDateString())
                ->whereIn('status', ['booked', 'waitlisted'])
                ->with('member')
                ->get()
                ->map(fn (ClassBooking $b) => $b->member)
                ->merge(PersonalTrainingSession::query()
                    ->whereDate('scheduled_at', $day->toDateString())
                    ->where('status', 'scheduled')
                    ->with('member')
                    ->get()
                    ->map(fn (PersonalTrainingSession $s) => $s->member))
                ->filter()
                ->unique('id');
            foreach ($affected as $member) {
                app(NotificationService::class)->queue(
                    $member, 'hari_libur',
                    "Halo {$member->name}, gym tutup pada {$day->format('d-m-Y')} ({$closure->name}). "
                        .'Jadwalmu pada tanggal itu dibatalkan, silakan booking ulang di hari lain.',
                    'hari-libur:'.$day->toDateString().':'.$member->id
                );
            }
            $bookings = ClassBooking::query()
                ->whereDate('booking_date', $day->toDateString())
                ->whereIn('status', ['booked', 'waitlisted'])
                ->update(['status' => 'cancelled', 'waitlisted_at' => null]);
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
