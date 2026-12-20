<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MembershipPackage;
use Illuminate\Http\JsonResponse;

class PackageController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => MembershipPackage::active()
                ->get(['id', 'name', 'description', 'duration_days', 'price']),
        ]);
    }
}
