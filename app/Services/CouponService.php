<?php

namespace App\Services;

use App\Models\Coupon;
use InvalidArgumentException;

class CouponService
{
    /**
     * Cari kupon dari kode ketikan dan pastikan masih bisa dipakai
     * hari ini. Pesan gagalnya sengaja sama untuk semua sebab,
     * supaya kode promo tidak bisa ditebak dari beda pesan.
     */
    public function findUsable(string $code): Coupon
    {
        $coupon = Coupon::query()
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $coupon) {
            throw new InvalidArgumentException('Kode kupon tidak bisa dipakai.');
        }
        if (! $coupon->is_active) {
            throw new InvalidArgumentException('Kode kupon tidak bisa dipakai.');
        }
        if ($coupon->valid_from && now()->startOfDay()->lt($coupon->valid_from)) {
            throw new InvalidArgumentException('Kode kupon tidak bisa dipakai.');
        }
        if ($coupon->valid_until && now()->startOfDay()->gt($coupon->valid_until)) {
            throw new InvalidArgumentException('Kode kupon tidak bisa dipakai.');
        }
        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new InvalidArgumentException('Kuota kode kupon sudah habis.');
        }

        return $coupon;
    }

    /**
     * Catat pemakaian kupon. Panggil di dalam transaksi aktivasi.
     * Kenaikan kuota bersyarat di satu perintah SQL, jadi dua
     * aktivasi bersamaan tidak bisa melewati batas kuota.
     */
    public function redeem(Coupon $coupon): void
    {
        $updated = Coupon::query()
            ->whereKey($coupon->id)
            ->where(fn ($q) => $q->whereNull('max_uses')
                ->orWhereColumn('used_count', '<', 'max_uses'))
            ->increment('used_count');
        if ($updated === 0) {
            throw new InvalidArgumentException('Kuota kode kupon sudah habis.');
        }
        $coupon->refresh();
    }
}
