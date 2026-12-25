<?php

namespace Tests\Feature;

use App\Models\ClassBooking;
use App\Models\ClosureDay;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Membership;
use App\Models\PersonalTrainingSession;
use App\Models\Trainer;
use App\Services\CheckInService;
use App\Services\ClassBookingService;
use App\Services\ClosureService;
use App\Services\PersonalTrainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day6ClosureTest extends TestCase
{
    use RefreshDatabase;

    private function activeMember(): Member
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);

        return $member;
    }

    public function test_close_cancels_bookings_and_pt_on_that_date_only(): void
    {
        $member = $this->activeMember();
        $date = now()->addDays(3);
        $class = GymClass::factory()->create(['day_of_week' => (int) $date->isoFormat('E')]);
        $booking = ClassBooking::factory()->create([
            'member_id' => $member->id, 'gym_class_id' => $class->id,
            'booking_date' => $date->toDateString(), 'status' => 'booked',
        ]);
        $other = ClassBooking::factory()->create([
            'member_id' => $member->id, 'gym_class_id' => $class->id,
            'booking_date' => $date->copy()->addWeek()->toDateString(), 'status' => 'booked',
        ]);
        $pt = PersonalTrainingSession::factory()->create([
            'member_id' => $member->id,
            'scheduled_at' => $date->copy()->setTime(17, 0), 'status' => 'scheduled',
        ]);

        $result = app(ClosureService::class)->close($date->toDateString(), 'Libur bersama');
        $this->assertSame(1, $result['bookings_cancelled']);
        $this->assertSame(1, $result['pt_cancelled']);
        $this->assertSame('cancelled', $booking->refresh()->status);
        $this->assertSame('cancelled', $pt->refresh()->status);
        $this->assertSame('booked', $other->refresh()->status);
        $this->assertTrue(ClosureDay::isClosedOn($date));
    }

    public function test_checkin_booking_and_pt_rejected_on_closure_day(): void
    {
        $member = $this->activeMember();
        ClosureDay::factory()->create(['closed_on' => now()->toDateString(), 'name' => 'Renovasi']);
        try {
            app(CheckInService::class)->checkIn($member);
            $this->fail('Check-in saat libur harus ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Renovasi', $e->getMessage());
        }

        $date = now()->addDays(2);
        ClosureDay::factory()->create(['closed_on' => $date->toDateString(), 'name' => 'Libur bersama']);
        $class = GymClass::factory()->create(['day_of_week' => (int) $date->isoFormat('E')]);
        try {
            app(ClassBookingService::class)->book($member, $class, $date->toDateString());
            $this->fail('Booking kelas saat libur harus ditolak.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(InvalidArgumentException::class);
        app(PersonalTrainingService::class)->book(
            $member, Trainer::factory()->create(), $date->copy()->setTime(17, 0)->format('Y-m-d H:i'));
    }

    public function test_past_closure_rejected_and_reopen_future_closure(): void
    {
        $service = app(ClosureService::class);
        try {
            $service->close(now()->subDay()->toDateString(), 'Sudah lewat');
            $this->fail('Hari libur masa lalu harus ditolak.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $result = $service->close(now()->addDays(5)->toDateString(), 'Perawatan');
        $service->reopen($result['closure']);
        $this->assertFalse(ClosureDay::isClosedOn(now()->addDays(5)));
    }
}
