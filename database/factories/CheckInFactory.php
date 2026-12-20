<?php

namespace Database\Factories;

use App\Models\CheckIn;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CheckIn> */
class CheckInFactory extends Factory
{
    protected $model = CheckIn::class;

    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'checked_in_at' => now(),
            'method' => 'manual',
        ];
    }
}
