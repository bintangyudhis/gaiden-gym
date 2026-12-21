<?php

namespace Tests\Feature;

use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\Member;
use App\Models\Membership;
use App\Services\CheckInService;
use App\Services\ClassBookingService;
use App\Services\EnquiryService;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day2ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_code_is_generated(): void
    {
        $member = Member::factory()->create();
        $this->assertSame('GG-'.str_pad((string) $member->id, 6, '0', STR_PAD_LEFT), $member->member_code);
    }

    public function test_check_in_by_code(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);
        $checkIn = app(CheckInService::class)->checkInByCode(strtolower($member->member_code));
        $this->assertSame('kode', $checkIn->method);
        $this->expectException(InvalidArgumentException::class);
        app(CheckInService::class)->checkInByCode('GG-999999');
    }

    public function test_freeze_and_unfreeze_shifts_end_date(): void
    {
        $membership = Membership::factory()->create(['ends_at' => now()->addDays(20)->toDateString()]);
        $service = app(MembershipService::class);
        $service->freeze($membership);
        $this->assertSame('frozen', $membership->refresh()->status);
        // Anggap dibekukan 5 hari lalu.
        $membership->update(['frozen_at' => now()->subDays(5)->toDateString()]);
        $service->unfreeze($membership);
        $membership->refresh();
        $this->assertSame('active', $membership->status);
        $this->assertSame(5, $membership->freeze_days_total);
        $this->assertSame(now()->addDays(25)->toDateString(), $membership->ends_at->toDateString());
    }

    public function test_enquiry_converts_without_duplicate_email(): void
    {
        $existing = Member::factory()->create(['email' => 'calon@example.test']);
        $enquiry = Enquiry::factory()->create(['email' => 'calon@example.test', 'status' => 'new']);
        $member = app(EnquiryService::class)->convertToMember($enquiry);
        $this->assertSame($existing->id, $member->id);
        $this->assertSame('converted', $enquiry->refresh()->status);
    }

    public function test_attendance_and_expiring_list(): void
    {
        $booking = ClassBooking::factory()->create([
            'booking_date' => now()->subDay()->toDateString(), 'status' => 'booked',
        ]);
        app(ClassBookingService::class)->markAttendance($booking, true);
        $this->assertSame('attended', $booking->refresh()->status);

        Membership::factory()->create(['ends_at' => now()->addDays(3)->toDateString()]);
        Membership::factory()->create(['ends_at' => now()->addDays(30)->toDateString()]);
        $this->assertCount(1, app(MembershipService::class)->expiringWithin(7));
        $this->artisan('gym:pengingat-membership')->assertExitCode(0);
    }
}
