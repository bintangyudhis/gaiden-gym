<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClosureDay;
use Illuminate\Http\JsonResponse;

class ClosureDayController extends Controller
{
    /** Hari libur yang akan datang, supaya member tidak datang saat gym tutup. */
    public function index(): JsonResponse
    {
        return response()->json(['data' => ClosureDay::query()->upcoming()->limit(30)->get()
            ->map(fn (ClosureDay $c) => [
                'closed_on' => $c->closed_on->toDateString(),
                'name' => $c->name,
                'note' => $c->note,
            ])]);
    }
}
