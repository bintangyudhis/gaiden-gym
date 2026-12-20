<?php

namespace Database\Factories;

use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassBooking> */
class ClassBookingFactory extends Factory
{
    protected $model = ClassBooking::class;

    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'gym_class_id' => GymClass::factory(),
            'booking_date' => now()->toDateString(),
            'status' => 'booked',
        ];
    }
}
