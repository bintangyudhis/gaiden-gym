<?php

namespace App\Services;

use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Member;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class ClassBookingService
{
    public function book(Member $member, GymClass $class, string $date): ClassBooking
    {
        if (! $class->is_active) {
            throw new InvalidArgumentException('Kelas tidak aktif.');
        }
        $day = Carbon::parse($date);
        if ($day->isPast() && ! $day->isToday()) {
            throw new InvalidArgumentException('Tanggal booking sudah lewat.');
        }
        if ((int) $day->isoFormat('E') !== $class->day_of_week) {
            throw new InvalidArgumentException('Kelas tidak ada pada hari itu.');
        }
        if (! $member->activeMembership()) {
            throw new InvalidArgumentException('Membership member sudah berakhir atau belum ada.');
        }
        $taken = ClassBooking::query()
            ->where('gym_class_id', $class->id)
            ->whereDate('booking_date', $date)
            ->where('status', 'booked')
            ->count();
        if ($taken >= $class->capacity) {
            throw new InvalidArgumentException('Kelas sudah penuh.');
        }

        return ClassBooking::updateOrCreate(
            [
                'member_id' => $member->id,
                'gym_class_id' => $class->id,
                'booking_date' => $date,
            ],
            ['status' => 'booked'],
        );
    }

    public function cancel(ClassBooking $booking): ClassBooking
    {
        if ($booking->status !== 'booked') {
            throw new InvalidArgumentException('Booking ini sudah tidak aktif.');
        }
        if ($booking->booking_date->isPast() && ! $booking->booking_date->isToday()) {
            throw new InvalidArgumentException('Booking yang sudah lewat tidak bisa dibatalkan.');
        }
        $booking->update(['status' => 'cancelled']);

        return $booking->refresh();
    }
}
