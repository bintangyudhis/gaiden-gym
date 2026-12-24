<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BodyMeasurement;
use App\Services\MeasurementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class MemberMeasurementController extends Controller
{
    public function index(Request $request, MeasurementService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }

        return response()->json([
            'data' => $member->bodyMeasurements()->latest('measured_on')->limit(100)->get()
                ->map(fn (BodyMeasurement $m) => $this->present($m)),
            'progress' => $service->progress($member),
        ]);
    }

    public function store(Request $request, MeasurementService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }
        $data = $request->validate([
            'measured_on' => ['sometimes', 'date_format:Y-m-d'],
            'weight_kg' => ['required', 'numeric'],
            'height_cm' => ['sometimes', 'nullable', 'numeric'],
            'body_fat_percent' => ['sometimes', 'nullable', 'numeric'],
            'muscle_mass_kg' => ['sometimes', 'nullable', 'numeric'],
            'waist_cm' => ['sometimes', 'nullable', 'numeric'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        try {
            $measurement = $service->record($member, $data);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $this->present($measurement)], 201);
    }

    public function destroy(Request $request, BodyMeasurement $measurement): JsonResponse
    {
        // Pengukuran milik member lain disamakan dengan tidak ditemukan.
        if (! $request->user()->member || $measurement->member_id !== $request->user()->member->id) {
            return response()->json(['message' => 'Pengukuran tidak ditemukan.'], 404);
        }
        $measurement->delete();

        return response()->json(['message' => 'Pengukuran dihapus.']);
    }

    private function present(BodyMeasurement $m): array
    {
        return [
            'id' => $m->id,
            'measured_on' => $m->measured_on->toDateString(),
            'weight_kg' => $m->weight_kg,
            'height_cm' => $m->height_cm,
            'body_fat_percent' => $m->body_fat_percent,
            'muscle_mass_kg' => $m->muscle_mass_kg,
            'waist_cm' => $m->waist_cm,
            'bmi' => $m->bmi(),
            'bmi_label' => $m->bmiLabel(),
            'note' => $m->note,
        ];
    }
}
