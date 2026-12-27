<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Services\ClassBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ClassBookingController extends Controller
{
    public function index(Request $request, ClassBookingService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }
        $rows = $member->classBookings()
            ->with('gymClass:id,name,starts_at,ends_at')
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->orderBy('booking_date')
            ->get();
        $positions = $service->waitlistPositions($rows);
        $bookings = $rows->map(fn (ClassBooking $b) => [
                'id' => $b->id,
                'class' => $b->gymClass->name,
                'booking_date' => $b->booking_date->toDateString(),
                'starts_at' => substr((string) $b->gymClass->starts_at, 0, 5),
                'status' => $b->status,
                'waitlist_position' => $positions[$b->id] ?? null,
            ]);

        return response()->json(['data' => $bookings]);
    }

    public function store(Request $request, ClassBookingService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }
        $data = $request->validate([
            'gym_class_id' => ['required', 'integer', 'exists:gym_classes,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'waitlist' => ['sometimes', 'boolean'],
        ]);
        try {
            $booking = $service->book($member, GymClass::findOrFail($data['gym_class_id']), $data['booking_date'], (bool) ($data['waitlist'] ?? false));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => [
            'id' => $booking->id,
            'class' => $booking->gymClass->name,
            'booking_date' => $booking->booking_date->toDateString(),
            'status' => $booking->status,
            'waitlist_position' => $service->waitlistPosition($booking),
        ]], 201);
    }

    public function destroy(Request $request, ClassBooking $booking, ClassBookingService $service): JsonResponse
    {
        // Booking milik member lain tidak boleh dibatalkan, samakan dengan tidak ditemukan.
        if (! $request->user()->member || $booking->member_id !== $request->user()->member->id) {
            return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        }
        try {
            $service->cancel($booking);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Booking dibatalkan.']);
    }
}
