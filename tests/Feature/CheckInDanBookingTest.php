<?php

namespace Tests\Feature;

use App\Models\GymClass;
use App\Models\Member;
use App\Models\Membership;
use App\Services\CheckInService;
use App\Services\ClassBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CheckInDanBookingTest extends TestCase
{
    use RefreshDatabase;

    private function memberWithMembership(): Member
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);

        return $member;
    }

    public function test_check_in_and_out(): void
    {
        $member = $this->memberWithMembership();
        $service = app(CheckInService::class);

        $checkIn = $service->checkIn($member);
        $this->assertNull($checkIn->checked_out_at);

        $out = $service->checkOut($member);
        $this->assertNotNull($out->checked_out_at);
    }

    public function test_double_check_in_is_rejected(): void
    {
        $member = $this->memberWithMembership();
        $service = app(CheckInService::class);
        $service->checkIn($member);

        $this->expectException(InvalidArgumentException::class);
        $service->checkIn($member);
    }

    public function test_check_in_without_membership_is_rejected(): void
    {
        $member = Member::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        app(CheckInService::class)->checkIn($member);
    }

    public function test_booking_respects_day_and_capacity(): void
    {
        $member = $this->memberWithMembership();
        $monday = now()->next('Monday');
        $class = GymClass::factory()->create(['day_of_week' => 1, 'capacity' => 1]);
        $service = app(ClassBookingService::class);

        $booking = $service->book($member, $class, $monday->toDateString());
        $this->assertSame('booked', $booking->status);

        $other = $this->memberWithMembership();
        try {
            $service->book($other, $class, $monday->toDateString());
            $this->fail('Booking kedua seharusnya ditolak karena kelas penuh.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('penuh', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $service->book($member, $class, $monday->copy()->addDay()->toDateString());
    }
}
