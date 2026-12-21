<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $member = $user->member;
        $membership = $member?->activeMembership();

        return response()->json([
            'data' => [
                'name' => $user->name,
                'email' => $user->email,
                'member' => $member ? [
                    'id' => $member->id,
                    'member_code' => $member->member_code,
                    'status' => $member->status,
                    'joined_at' => $member->joined_at?->toDateString(),
                ] : null,
                'membership' => $membership ? [
                    'package' => $membership->membershipPackage->name,
                    'starts_at' => $membership->starts_at->toDateString(),
                    'ends_at' => $membership->ends_at->toDateString(),
                    'status' => $membership->status,
                    'days_remaining' => $membership->daysRemaining(),
                ] : null,
            ],
        ]);
    }
}
