<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\GymClass;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Services\ClassBookingService;
use App\Services\CouponService;
use App\Services\MembershipService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day3ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_discount_applies_to_invoice_and_counts_use(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create(['price' => 250000]);
        $coupon = Coupon::factory()->create(['code' => 'hemat20', 'discount_percent' => 20, 'max_uses' => 1]);

        $membership = app(MembershipService::class)->activate($member, $package, coupon: $coupon);

        $this->assertSame(200000, $membership->price_paid);
        $this->assertSame(200000, Invoice::query()->first()->amount);
        $this->assertSame(1, $coupon->refresh()->used_count);
        $this->assertSame('HEMAT20', $coupon->code);
    }

    public function test_expired_and_exhausted_coupons_are_rejected(): void
    {
        Coupon::factory()->create(['code' => 'LAMA', 'valid_until' => now()->subDay()->toDateString()]);
        Coupon::factory()->create(['code' => 'HABIS', 'max_uses' => 2, 'used_count' => 2]);

        foreach (['LAMA', 'HABIS', 'TIDAKADA'] as $code) {
            try {
                app(CouponService::class)->findUsable($code);
                $this->fail("Kupon {$code} seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_waitlist_promotes_next_member_when_booking_cancelled(): void
    {
        $service = app(ClassBookingService::class);
        $class = GymClass::factory()->create([
            'day_of_week' => (int) now()->addDay()->isoFormat('E'), 'capacity' => 1,
        ]);
        $today = now()->addDay()->toDateString();
        $first = Member::factory()->create();
        Membership::factory()->create(['member_id' => $first->id]);
        $second = Member::factory()->create();
        Membership::factory()->create(['member_id' => $second->id]);

        $booked = $service->book($first, $class, $today);
        $waiting = $service->book($second, $class, $today, allowWaitlist: true);
        $this->assertSame('waitlisted', $waiting->status);
        $this->assertSame(1, $service->waitlistPosition($waiting));

        $service->cancel($booked);
        $this->assertSame('booked', $waiting->refresh()->status);
        $this->assertNull($service->waitlistPosition($waiting));
    }

    public function test_monthly_report_counts_revenue_and_unpaid(): void
    {
        $member = Member::factory()->create(['joined_at' => now()->toDateString()]);
        Invoice::factory()->create([
            'member_id' => $member->id, 'amount' => 250000, 'status' => 'paid',
            'paid_at' => now(), 'payment_method' => 'transfer',
        ]);
        Invoice::factory()->create(['member_id' => $member->id, 'amount' => 150000, 'status' => 'unpaid']);

        $report = app(ReportService::class);
        $summary = $report->monthlySummary();
        $this->assertSame(250000, $summary['revenue']);
        $this->assertSame(150000, $summary['unpaid_total']);
        $this->assertSame(1, $summary['new_members']);
        $this->assertSame('transfer', $report->revenueByPaymentMethod()[0]['payment_method']);
        $this->assertCount(6, $report->monthlyRevenue());
    }

    public function test_reminder_recorded_once_per_day(): void
    {
        $membership = Membership::factory()->create(['ends_at' => now()->addDays(3)->toDateString()]);
        $service = app(MembershipService::class);

        $this->assertCount(1, $service->pendingReminders());
        $service->recordReminder($membership);
        $service->recordReminder($membership);
        $this->assertCount(0, $service->pendingReminders());
        $this->assertDatabaseCount('membership_reminders', 1);
    }
}
