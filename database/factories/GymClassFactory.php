<?php

namespace Database\Factories;

use App\Models\GymClass;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GymClass> */
class GymClassFactory extends Factory
{
    protected $model = GymClass::class;

    public function definition(): array
    {
        return [
            'trainer_id' => Trainer::factory(),
            'name' => fake()->randomElement(['Yoga Pagi', 'HIIT Sore', 'Strength Dasar']),
            'day_of_week' => 1,
            'starts_at' => '07:00:00',
            'ends_at' => '08:00:00',
            'capacity' => 20,
            'is_active' => true,
        ];
    }
}
