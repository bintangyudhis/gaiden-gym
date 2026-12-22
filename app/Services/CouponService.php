<?php

namespace App\Services;

use App\Models\Coupon;
use InvalidArgumentException;

class CouponService
{
    /** Cari kupon dari kode ketikan dan pastikan masih bisa dipakai hari ini. */
    public function findUsable(string $code): Coupon
    {
        $coupon = Coupon::query()
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $coupon) {
            throw new InvalidArgumentException('Kode kupon tidak ditemukan.');
        }
        if (! $coupon->is_active) {
            throw new InvalidArgumentException('Kode kupon sudah tidak aktif.');
        }
        if ($coupon->valid_from && now()->startOfDay()->lt($coupon->valid_from)) {
            throw new InvalidArgumentException('Kode kupon belum mulai berlaku.');
        }
        if ($coupon->valid_until && now()->startOfDay()->gt($coupon->valid_until)) {
            throw new InvalidArgumentException('Kode kupon sudah kedaluwarsa.');
        }
        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new InvalidArgumentException('Kuota kode kupon sudah habis.');
        }

        return $coupon;
    }

    /** Catat pemakaian kupon. Panggil di dalam transaksi aktivasi. */
    public function redeem(Coupon $coupon): void
    {
        $coupon->increment('used_count');
    }
}
