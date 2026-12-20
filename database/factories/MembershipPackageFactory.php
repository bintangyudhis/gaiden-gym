<?php

namespace Database\Factories;

use App\Models\MembershipPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MembershipPackage> */
class MembershipPackageFactory extends Factory
{
    protected $model = MembershipPackage::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Reguler 1 Bulan', 'Reguler 3 Bulan', 'Tahunan', 'Pelajar']),
            'description' => fake()->sentence(),
            'duration_days' => 30,
            'price' => 250000,
            'is_active' => true,
            'sort' => 0,
        ];
    }
}
