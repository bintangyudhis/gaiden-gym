<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassBooking;
use App\Models\GymClass;
use Illuminate\Http\JsonResponse;

class GymClassController extends Controller
{
    public function index(): JsonResponse
    {
        $classes = GymClass::query()
            ->with('trainer:id,name,specialty')
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('starts_at')
            ->get();
        // Sisa kursi semua kelas dihitung dalam satu query agregat,
        // bukan satu query per kelas.
        $taken = ClassBooking::query()
            ->whereIn('gym_class_id', $classes->pluck('id'))
            ->where('status', 'booked')
            ->whereBetween('booking_date', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->selectRaw('gym_class_id, booking_date, COUNT(*) as total')
            ->groupBy('gym_class_id', 'booking_date')
            ->get()
            ->keyBy(fn ($row) => $row->gym_class_id.'|'.substr((string) $row->booking_date, 0, 10));

        $classes = $classes->map(fn (GymClass $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'day' => $class->dayName(),
                'day_of_week' => $class->day_of_week,
                'starts_at' => substr((string) $class->starts_at, 0, 5),
                'ends_at' => substr((string) $class->ends_at, 0, 5),
                'capacity' => $class->capacity,
                'trainer' => $class->trainer?->name,
                'next_session_date' => $class->nextSessionDate()->toDateString(),
                'seats_left' => max(0, $class->capacity - (int) ($taken[$class->id.'|'.$class->nextSessionDate()->toDateString()]->total ?? 0)),
            ]);

        return response()->json(['data' => $classes]);
    }
}
