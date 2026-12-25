<?php

namespace Database\Factories;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipment> */
class EquipmentFactory extends Factory
{
    protected $model = Equipment::class;

    public function definition(): array
    {
        return [
            'code' => 'ALAT-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => 'Treadmill',
            'category' => 'Kardio',
            'quantity' => 2,
            'status' => 'available',
            'location' => 'Area kardio',
            'purchased_at' => now()->subMonths(6)->toDateString(),
            'last_maintained_at' => now()->subDays(10)->toDateString(),
            'maintenance_interval_days' => 90,
        ];
    }
}
