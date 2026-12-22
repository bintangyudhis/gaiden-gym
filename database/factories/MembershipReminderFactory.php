<?php

namespace Database\Factories;

use App\Models\Membership;
use App\Models\MembershipReminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MembershipReminder> */
class MembershipReminderFactory extends Factory
{
    protected $model = MembershipReminder::class;

    public function definition(): array
    {
        return [
            'membership_id' => Membership::factory(),
            'reminded_on' => now()->toDateString(),
            'channel' => 'manual',
        ];
    }
}
