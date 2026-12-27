<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;

class EquipmentController extends Controller
{
    /** Daftar alat untuk calon member, tanpa catatan internal perawatan. */
    public function index(): JsonResponse
    {
        return response()->json(['data' => Equipment::query()
            ->where('status', '!=', 'retired')->orderBy('category')->orderBy('name')
            ->limit(200)->get()
            ->map(fn (Equipment $e) => [
                'code' => $e->code,
                'name' => $e->name,
                'category' => $e->category,
                'quantity' => $e->quantity,
                'location' => $e->location,
                'status' => $e->status,
                'status_label' => $e->statusLabel(),
            ])]);
    }
}
