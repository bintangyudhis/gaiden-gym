<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Membership> */
class MembershipFactory extends Factory
{
    protected $model = Membership::class;

    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'membership_package_id' => MembershipPackage::factory(),
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addDays(29)->toDateString(),
            'status' => 'active',
            'price_paid' => 250000,
        ];
    }
}
