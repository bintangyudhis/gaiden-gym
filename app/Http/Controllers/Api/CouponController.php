<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MembershipPackage;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CouponController extends Controller
{
    /** Cek kode kupon untuk satu paket, tanpa mencatat pemakaian. */
    public function check(Request $request, CouponService $service): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'membership_package_id' => ['required', 'integer', 'exists:membership_packages,id'],
        ]);
        $package = MembershipPackage::findOrFail($data['membership_package_id']);
        if (! $package->is_active) {
            return response()->json(['message' => 'Paket tidak aktif.'], 422);
        }
        try {
            $coupon = $service->findUsable($data['code']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => [
            'code' => $coupon->code,
            'name' => $coupon->name,
            'discount_percent' => $coupon->discount_percent,
            'package_price' => $package->price,
            'discounted_price' => $coupon->discountedPrice($package->price),
        ]]);
    }
}
