<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CheckInController extends Controller
{
    public function store(Request $request, CheckInService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }

        try {
            $checkIn = $service->checkIn($member, 'api');
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'id' => $checkIn->id,
                'checked_in_at' => $checkIn->checked_in_at->toIso8601String(),
            ],
        ], 201);
    }

    /** Check-in dari meja depan: hanya admin/staff yang boleh memakai kode member orang lain. */
    public function storeByCode(Request $request, CheckInService $service): JsonResponse
    {
        if (! $request->user()->hasAnyRole(['admin', 'staff'])) {
            return response()->json(['message' => 'Hanya admin atau staff yang bisa check-in memakai kode member.'], 403);
        }
        $data = $request->validate(['member_code' => ['required', 'string', 'max:20']]);
        try {
            $checkIn = $service->checkInByCode($data['member_code']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => [
            'id' => $checkIn->id,
            'member' => $checkIn->member->name,
            'member_code' => $checkIn->member->member_code,
            'checked_in_at' => $checkIn->checked_in_at->toIso8601String(),
        ]], 201);
    }

    public function checkout(Request $request, CheckInService $service): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }

        try {
            $checkIn = $service->checkOut($member);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'id' => $checkIn->id,
                'checked_out_at' => $checkIn->checked_out_at->toIso8601String(),
            ],
        ]);
    }
}
