<?php

namespace Database\Factories;

use App\Models\BodyMeasurement;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BodyMeasurement> */
class BodyMeasurementFactory extends Factory
{
    protected $model = BodyMeasurement::class;

    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'measured_on' => now()->toDateString(),
            'weight_kg' => 70.5,
            'height_cm' => 170,
            'body_fat_percent' => 18.5,
            'muscle_mass_kg' => 32.4,
            'waist_cm' => 82,
        ];
    }
}
