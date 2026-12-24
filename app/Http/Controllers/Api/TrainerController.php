<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trainer;
use Illuminate\Http\JsonResponse;

class TrainerController extends Controller
{
    /** Daftar trainer aktif untuk dipilih saat booking sesi personal training. */
    public function index(): JsonResponse
    {
        return response()->json(['data' => Trainer::query()
            ->where('is_active', true)->orderBy('name')
            ->get(['id', 'name', 'specialty'])
            ->map(fn (Trainer $t) => ['id' => $t->id, 'name' => $t->name, 'specialty' => $t->specialty])]);
    }
}
