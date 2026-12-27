<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Services\CheckInService;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day8AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_future_membership_does_not_grant_access_today(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create([
            'member_id' => $member->id,
            'starts_at' => now()->addDays(10)->toDateString(),
            'ends_at' => now()->addDays(39)->toDateString(),
        ]);

        $this->assertNull($member->activeMembership());
        $this->assertNotNull($member->membershipOn(now()->addDays(15)));
        $this->expectException(InvalidArgumentException::class);
        app(CheckInService::class)->checkIn($member);
    }

    public function test_renewal_chains_after_future_membership(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create(['duration_days' => 30]);
        Membership::factory()->create([
            'member_id' => $member->id,
            'starts_at' => now()->addDays(10)->toDateString(),
            'ends_at' => now()->addDays(39)->toDateString(),
        ]);

        $renewal = app(MembershipService::class)->activate($member, $package);

        $this->assertSame(now()->addDays(40)->toDateString(), $renewal->starts_at->toDateString());
    }
}
