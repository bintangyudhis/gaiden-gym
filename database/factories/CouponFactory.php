<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => 'PROMO'.fake()->unique()->numerify('##'),
            'name' => 'Promo contoh',
            'discount_percent' => 10,
            'valid_from' => now()->subDay()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'max_uses' => null,
            'used_count' => 0,
            'is_active' => true,
        ];
    }
}
