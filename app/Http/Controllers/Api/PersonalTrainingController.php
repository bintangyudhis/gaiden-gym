<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PersonalTrainingSession;
use App\Models\Trainer;
use App\Services\PersonalTrainingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PersonalTrainingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }

        return response()->json(['data' => $member->personalTrainingSessions()
            ->with('trainer:id,name,specialty')
            ->where('scheduled_at', '>=', now()->subDays(30))
            ->orderBy('scheduled_at')->limit(50)->get()
            ->map(fn (PersonalTrainingSession $s) => $this->present($s))]);
    }

    public function store(Request $request, PersonalTrainingService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }
        $data = $request->validate([
            'trainer_id' => ['required', 'integer', 'exists:trainers,id'],
            'scheduled_at' => ['required', 'date_format:Y-m-d H:i'],
            'duration_minutes' => ['sometimes', 'integer'],
            'focus' => ['sometimes', 'nullable', 'string', 'max:120'],
        ]);
        try {
            $session = $service->book(
                $member,
                Trainer::findOrFail($data['trainer_id']),
                $data['scheduled_at'],
                (int) ($data['duration_minutes'] ?? 60),
                $data['focus'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $this->present($session->load('trainer'))], 201);
    }

    public function destroy(Request $request, PersonalTrainingSession $session, PersonalTrainingService $service): JsonResponse
    {
        // Sesi milik member lain disamakan dengan tidak ditemukan.
        if (! $request->user()->member || $session->member_id !== $request->user()->member->id) {
            return response()->json(['message' => 'Sesi tidak ditemukan.'], 404);
        }
        try {
            $service->cancel($session);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Sesi dibatalkan.']);
    }

    private function present(PersonalTrainingSession $s): array
    {
        return [
            'id' => $s->id,
            'trainer' => $s->trainer?->name,
            'trainer_id' => $s->trainer_id,
            'scheduled_at' => $s->scheduled_at->format('Y-m-d H:i'),
            'ends_at' => $s->endsAt()->format('Y-m-d H:i'),
            'duration_minutes' => $s->duration_minutes,
            'status' => $s->status,
            'status_label' => $s->statusLabel(),
            'focus' => $s->focus,
        ];
    }
}
