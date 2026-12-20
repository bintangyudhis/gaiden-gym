<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Member;
use App\Models\MembershipPackage;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_activate_creates_membership_and_invoice(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create(['duration_days' => 30, 'price' => 250000]);

        $membership = app(MembershipService::class)->activate($member, $package, paid: true, paymentMethod: 'qris');

        $this->assertSame('active', $membership->status);
        $this->assertEquals(29, $membership->starts_at->diffInDays($membership->ends_at));
        $invoice = Invoice::first();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(250000, $invoice->amount);
        $this->assertMatchesRegularExpression('/^INV-\d{6}-0001$/', $invoice->number);
    }

    public function test_renewal_starts_after_current_membership_ends(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create(['duration_days' => 30]);
        $service = app(MembershipService::class);

        $first = $service->activate($member, $package);
        $second = $service->activate($member, $package);

        $this->assertTrue($second->starts_at->equalTo($first->ends_at->copy()->addDay()));
        $this->assertSame(2, Invoice::count());
    }

    public function test_inactive_package_is_rejected(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create(['is_active' => false]);

        $this->expectException(InvalidArgumentException::class);
        app(MembershipService::class)->activate($member, $package);
    }

    public function test_expire_overdue_marks_old_memberships(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create();
        $membership = app(MembershipService::class)->activate($member, $package);
        $membership->update(['ends_at' => now()->subDay()->toDateString()]);

        $this->assertSame(1, app(MembershipService::class)->expireOverdue());
        $this->assertSame('expired', $membership->refresh()->status);
    }

    public function test_mark_paid_and_void_guard(): void
    {
        $invoice = Invoice::factory()->create(['status' => 'unpaid']);
        $paid = app(MembershipService::class)->markPaid($invoice, 'tunai');
        $this->assertSame('paid', $paid->status);
        $this->assertNotNull($paid->paid_at);

        $void = Invoice::factory()->create(['status' => 'void']);
        $this->expectException(InvalidArgumentException::class);
        app(MembershipService::class)->markPaid($void, 'tunai');
    }
}
