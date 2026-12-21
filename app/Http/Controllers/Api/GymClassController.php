<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
            ->get()
            ->map(fn (GymClass $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'day' => $class->dayName(),
                'day_of_week' => $class->day_of_week,
                'starts_at' => substr((string) $class->starts_at, 0, 5),
                'ends_at' => substr((string) $class->ends_at, 0, 5),
                'capacity' => $class->capacity,
                'trainer' => $class->trainer?->name,
                'next_session_date' => $class->nextSessionDate()->toDateString(),
                'seats_left' => $class->seatsLeftOn($class->nextSessionDate()->toDateString()),
            ]);

        return response()->json(['data' => $classes]);
    }
}
