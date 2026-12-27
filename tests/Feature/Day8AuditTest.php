<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Coupon;
use App\Models\Member;
use App\Models\NotificationOutbox;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Services\CheckInService;
use App\Models\GymClass;
use App\Models\Invoice;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\ClassBookingService;
use App\Services\ClosureService;
use App\Services\ReportService;
use App\Services\WhatsAppSender;
use App\Services\CouponService;
use App\Services\MidtransService;
use App\Services\NotificationDispatcher;
use App\Models\Trainer;
use App\Services\MembershipService;
use App\Services\PaymentService;
use App\Services\PersonalTrainingService;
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

    public function test_booking_requires_membership_covering_booking_date(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create([
            'member_id' => $member->id,
            'starts_at' => now()->subDays(20)->toDateString(),
            'ends_at' => now()->addDays(3)->toDateString(),
        ]);
        // Kelas 14 hari lagi, sesudah membership berakhir.
        $date = now()->addDays(14);
        $class = GymClass::factory()->create(['day_of_week' => (int) $date->isoFormat('E')]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tidak mencakup tanggal booking');
        app(ClassBookingService::class)->book($member, $class, $date->toDateString());
    }

    public function test_inactive_member_cannot_book_class(): void
    {
        $member = Member::factory()->create(['status' => 'inactive']);
        Membership::factory()->create(['member_id' => $member->id]);
        $date = now()->addDay();
        $class = GymClass::factory()->create(['day_of_week' => (int) $date->isoFormat('E')]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Member tidak aktif');
        app(ClassBookingService::class)->book($member, $class, $date->toDateString());
    }

    public function test_rebooking_full_class_keeps_existing_seat(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);
        $date = now()->addDay();
        $class = GymClass::factory()->create([
            'day_of_week' => (int) $date->isoFormat('E'), 'capacity' => 1,
        ]);
        $service = app(ClassBookingService::class);
        $first = $service->book($member, $class, $date->toDateString());
        $again = $service->book($member, $class, $date->toDateString(), true);

        $this->assertSame($first->id, $again->id);
        $this->assertSame('booked', $again->status);
    }

    public function test_pt_session_requires_membership_covering_session_date(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create([
            'member_id' => $member->id,
            'starts_at' => now()->subDays(20)->toDateString(),
            'ends_at' => now()->addDays(3)->toDateString(),
        ]);
        $trainer = Trainer::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tidak mencakup tanggal sesi');
        app(PersonalTrainingService::class)->book(
            $member, $trainer, now()->addDays(10)->format('Y-m-d H:i')
        );
    }

    public function test_stale_open_check_in_is_closed_on_next_visit(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);
        $stale = CheckIn::create([
            'member_id' => $member->id,
            'checked_in_at' => now()->subDay()->setTime(9, 0),
            'method' => 'manual',
        ]);

        app(CheckInService::class)->checkIn($member);

        $this->assertSame(
            now()->subDay()->endOfDay()->format('Y-m-d H:i:s'),
            $stale->refresh()->checked_out_at->format('Y-m-d H:i:s')
        );
        $this->assertSame(1, $member->checkIns()->whereNull('checked_out_at')->count());
    }

    public function test_coupon_redeem_cannot_pass_quota(): void
    {
        $coupon = Coupon::factory()->create(['max_uses' => 1, 'used_count' => 1]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Kuota kode kupon sudah habis');
        app(CouponService::class)->redeem($coupon);
    }

    public function test_paid_activation_writes_payment_ledger(): void
    {
        $member = Member::factory()->create();
        $package = MembershipPackage::factory()->create(['price' => 300000]);

        app(MembershipService::class)->activate($member, $package, true, 'tunai');

        $invoice = Invoice::firstOrFail();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(0, $invoice->balance());
        $this->assertSame(300000, $invoice->paidAmount());
    }

    public function test_mark_paid_records_balance_in_ledger(): void
    {
        $invoice = Invoice::factory()->create(['amount' => 200000]);

        app(MembershipService::class)->markPaid($invoice, 'transfer');

        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame(0, $invoice->balance());
        $this->assertSame(1, $invoice->payments()->count());
    }

    public function test_payment_reference_cannot_move_to_another_invoice(): void
    {
        $first = Invoice::factory()->create(['amount' => 100000]);
        $second = Invoice::factory()->create(['amount' => 100000]);
        $service = app(PaymentService::class);
        $service->record($first, 100000, 'transfer', 'REF-SAMA');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('sudah dipakai untuk pembayaran lain');
        $service->record($second, 100000, 'transfer', 'REF-SAMA');
    }

    public function test_refund_reopens_invoice_and_queues_notice(): void
    {
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $payment = app(PaymentService::class)->record($invoice, 100000, 'tunai', 'REF-REFUND');

        app(PaymentService::class)->refund($payment);

        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertNull($invoice->payment_method);
        $this->assertDatabaseHas('notification_outbox', ['dedupe_key' => 'refund:REF-REFUND']);
    }

    public function test_settled_attempt_is_not_downgraded_by_late_notification(): void
    {
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $attempt = PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 100000, 'order_id' => 'ORDER-AUDIT-1',
        ]);
        $service = app(MidtransService::class);
        $service->applyResult($attempt, ['transaction_status' => 'settlement', 'gross_amount' => '100000.00']);
        $service->applyResult($attempt->refresh(), ['transaction_status' => 'expire', 'gross_amount' => '100000.00']);

        $this->assertSame('settled', $attempt->refresh()->status);
        $this->assertSame('paid', $invoice->refresh()->status);
    }

    public function test_midtrans_refund_reopens_invoice(): void
    {
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $attempt = PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 100000, 'order_id' => 'ORDER-AUDIT-2',
        ]);
        $service = app(MidtransService::class);
        $service->applyResult($attempt, ['transaction_status' => 'settlement', 'gross_amount' => '100000.00']);
        $service->applyResult($attempt->refresh(), ['transaction_status' => 'refund', 'gross_amount' => '100000.00']);

        $this->assertSame('refunded', $attempt->refresh()->status);
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $this->assertSame(100000, $invoice->balance());
    }

    public function test_midtrans_amount_mismatch_is_not_recorded(): void
    {
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $attempt = PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 100000, 'order_id' => 'ORDER-AUDIT-3',
        ]);

        app(MidtransService::class)->applyResult($attempt, [
            'transaction_status' => 'settlement', 'gross_amount' => '50000.00',
        ]);

        $this->assertSame(0, $invoice->payments()->count());
        $this->assertSame('unpaid', $invoice->refresh()->status);
    }

    public function test_stale_attempt_with_wrong_amount_is_cancelled(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-tes']);
        \Illuminate\Support\Facades\Http::fake([
            'app.sandbox.midtrans.com/*' => \Illuminate\Support\Facades\Http::response([
                'token' => 'snap-baru', 'redirect_url' => 'https://example.test/bayar',
            ]),
        ]);
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $stale = PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 80000,
            'status' => 'pending', 'expires_at' => now()->addDay(),
        ]);

        app(MidtransService::class)->createAttempt($invoice->refresh());

        $this->assertSame('cancelled', $stale->refresh()->status);
    }

    public function test_api_token_expires_and_replaces_same_device(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-kuat']);
        $payload = ['email' => $user->email, 'password' => 'rahasia-kuat', 'device_name' => 'hp'];

        $this->postJson('/api/v1/auth/token', $payload)->assertOk()->assertJsonStructure(['token', 'expires_at']);
        $this->postJson('/api/v1/auth/token', $payload)->assertOk();

        $this->assertSame(1, $user->tokens()->count());
        $this->assertNotNull($user->tokens()->first()->expires_at);
        $this->assertTrue($user->tokens()->first()->expires_at->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_staff_cannot_delete_or_write_finance_in_panel(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $invoice = Invoice::factory()->create();

        $this->actingAs($staff);
        $this->assertFalse(\App\Filament\Resources\Invoices\InvoiceResource::canDelete($invoice));
        $this->assertFalse(\App\Filament\Resources\Invoices\InvoiceResource::canCreate());
        $this->assertFalse(\App\Filament\Resources\Members\MemberResource::canDeleteAny());

        $this->actingAs($admin);
        $this->assertTrue(\App\Filament\Resources\Invoices\InvoiceResource::canDelete($invoice));
        $this->assertTrue(\App\Filament\Resources\Invoices\InvoiceResource::canCreate());
    }

    public function test_reactivated_booking_joins_back_of_waitlist(): void
    {
        $date = now()->addDay();
        $class = GymClass::factory()->create([
            'day_of_week' => (int) $date->isoFormat('E'), 'capacity' => 1,
        ]);
        $service = app(ClassBookingService::class);
        $members = collect(range(1, 3))->map(function () {
            $m = Member::factory()->create();
            Membership::factory()->create(['member_id' => $m->id]);

            return $m;
        });
        $service->book($members[0], $class, $date->toDateString());
        $cancelled = $service->book($members[1], $class, $date->toDateString(), true);
        $service->cancel($cancelled);
        $waiting = $service->book($members[2], $class, $date->toDateString(), true);
        $reactivated = $service->book($members[1], $class, $date->toDateString(), true);

        $this->assertSame(1, $service->waitlistPosition($waiting->refresh()));
        $this->assertSame(2, $service->waitlistPosition($reactivated->refresh()));
    }

    public function test_booking_class_that_already_started_today_is_rejected(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);
        $class = GymClass::factory()->create([
            'day_of_week' => (int) now()->isoFormat('E'),
            'starts_at' => now()->subHour()->format('H:i:s'),
            'ends_at' => now()->addHour()->format('H:i:s'),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('sudah mulai');
        app(ClassBookingService::class)->book($member, $class, now()->toDateString());
    }

    public function test_closure_cancels_and_notifies_affected_member(): void
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);
        $date = now()->addDay();
        $class = GymClass::factory()->create(['day_of_week' => (int) $date->isoFormat('E')]);
        $booking = app(ClassBookingService::class)->book($member, $class, $date->toDateString());

        app(ClosureService::class)->close($date->toDateString(), 'Renovasi');

        $this->assertSame('cancelled', $booking->refresh()->status);
        $this->assertDatabaseHas('notification_outbox', [
            'dedupe_key' => 'hari-libur:'.$date->toDateString().':'.$member->id,
        ]);
    }

    public function test_monthly_summary_unpaid_total_counts_balance_only(): void
    {
        $invoice = Invoice::factory()->create(['amount' => 300000, 'status' => 'unpaid']);
        app(PaymentService::class)->record($invoice, 100000, 'tunai', 'REF-CICIL-AUDIT');

        $summary = app(ReportService::class)->monthlySummary();

        $this->assertSame(200000, $summary['unpaid_total']);
        $this->assertSame(1, $summary['unpaid_count']);
    }

    public function test_notification_claim_prevents_double_send(): void
    {
        $item = NotificationOutbox::factory()->create([
            'channel' => 'email', 'recipient' => 'member@example.test', 'status' => 'sending',
        ]);

        $result = app(NotificationDispatcher::class)->dispatchOne($item);

        $this->assertSame('skipped', $result);
        $this->assertSame('sending', $item->refresh()->status);
    }

    public function test_whatsapp_body_status_false_is_a_failure(): void
    {
        config([
            'services.whatsapp.api_url' => 'https://wa.example.test/send',
            'services.whatsapp.api_token' => 'token-tes',
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'wa.example.test/*' => \Illuminate\Support\Facades\Http::response([
                'status' => false, 'message' => 'nomor tidak terdaftar',
            ]),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('nomor tidak terdaftar');
        app(WhatsAppSender::class)->send('081200000000', 'Halo');
    }

    public function test_enquiry_honeypot_and_duplicate_guard(): void
    {
        $payload = ['name' => 'Calon', 'phone' => '0812 3456 7890'];
        $this->post('/enquiry', $payload)->assertSessionHas('sukses');
        $this->post('/enquiry', $payload)->assertSessionHas('sukses');
        $this->post('/enquiry', $payload + ['website' => 'http://spam.example'])
            ->assertSessionHas('sukses');

        $this->assertDatabaseCount('enquiries', 1);
        $this->assertDatabaseHas('enquiries', ['phone' => '081234567890']);
    }

    public function test_future_membership_cannot_be_frozen(): void
    {
        $membership = Membership::factory()->create([
            'starts_at' => now()->addDays(5)->toDateString(),
            'ends_at' => now()->addDays(34)->toDateString(),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('belum mulai');
        app(MembershipService::class)->freeze($membership);
    }

    public function test_invoice_export_neutralizes_spreadsheet_formula(): void
    {
        $member = Member::factory()->create(['name' => '=HYPERLINK("http://jahat.example")']);
        Invoice::factory()->create(['member_id' => $member->id]);
        $file = tempnam(sys_get_temp_dir(), 'invoice-').'.csv';

        $this->artisan('gym:ekspor-invoice', ['--file' => $file])->assertSuccessful();
        $csv = file_get_contents($file);
        unlink($file);

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_webhook_pending_then_confirmed_uses_one_ledger_row(): void
    {
        config(['services.payment.webhook_secret' => 'rahasia-audit']);
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $send = function (string $status) use ($invoice) {
            $body = json_encode([
                'invoice_number' => $invoice->number, 'reference' => 'GW-AUDIT-1',
                'amount' => 100000, 'gateway' => 'tes', 'status' => $status,
            ]);

            return $this->call('POST', '/api/v1/payments/webhook', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_GAIDEN_SIGNATURE' => hash_hmac('sha256', $body, 'rahasia-audit'),
            ], $body);
        };

        $send('pending')->assertOk()->assertJsonPath('data.status', 'pending');
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $send('confirmed')->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame(1, $invoice->payments()->count());
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
    }
}
