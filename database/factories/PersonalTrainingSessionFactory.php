<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\PersonalTrainingSession;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PersonalTrainingSession> */
class PersonalTrainingSessionFactory extends Factory
{
    protected $model = PersonalTrainingSession::class;

    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'trainer_id' => Trainer::factory(),
            'scheduled_at' => now()->addDay()->setTime(17, 0),
            'duration_minutes' => 60,
            'status' => 'scheduled',
            'focus' => 'Strength dasar',
        ];
    }
}
