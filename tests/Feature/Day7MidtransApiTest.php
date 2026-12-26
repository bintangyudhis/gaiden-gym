<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class Day7MidtransApiTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        config(['services.midtrans.server_key' => 'SB-Mid-server-tes',
                'services.midtrans.client_key' => 'SB-Mid-client-tes',
                'services.midtrans.is_production' => false]);
    }
    private function notification(PaymentAttempt $attempt, string $status = 'settlement', ?string $signature = null): array {
        $payload = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => number_format($attempt->amount, 2, '.', ''),
            'transaction_status' => $status,
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = $signature ?? hash('sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-tes');
        return $payload;
    }
    public function test_member_gets_snap_token_only_for_own_invoice(): void {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'snap-token-api',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-api',
        ])]);
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        $mine = Invoice::factory()->create(['member_id' => $member->id, 'amount' => 250000]);
        $other = Invoice::factory()->create(['amount' => 250000]);
        $this->postJson('/api/v1/me/invoices/'.$mine->id.'/pay')->assertUnauthorized();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/invoices/'.$other->id.'/pay')->assertNotFound();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/invoices/'.$mine->id.'/pay')
            ->assertOk()
            ->assertJsonPath('data.snap_token', 'snap-token-api')
            ->assertJsonPath('data.amount', 250000)
            ->assertJsonPath('data.client_key', 'SB-Mid-client-tes');
        // Meminta tautan bayar tidak pernah menandai invoice lunas.
        $this->assertSame('unpaid', $mine->refresh()->status);
    }
    public function test_notification_requires_signature_and_settles_once(): void {
        $invoice = Invoice::factory()->create(['amount' => 300000]);
        $attempt = PaymentAttempt::factory()->create(['invoice_id' => $invoice->id, 'amount' => 300000]);
        $this->postJson('/api/v1/payments/midtrans/notification', $this->notification($attempt, 'settlement', 'salah'))
            ->assertUnauthorized();
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $this->postJson('/api/v1/payments/midtrans/notification', $this->notification($attempt))
            ->assertOk()->assertJsonPath('data.status', 'settled')
            ->assertJsonPath('data.invoice_status', 'paid');
        $this->postJson('/api/v1/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->assertSame(1, $invoice->payments()->count());
    }
    public function test_pending_and_unknown_notifications_do_not_mark_paid(): void {
        $invoice = Invoice::factory()->create(['amount' => 300000]);
        $attempt = PaymentAttempt::factory()->create(['invoice_id' => $invoice->id, 'amount' => 300000]);
        $this->postJson('/api/v1/payments/midtrans/notification', $this->notification($attempt, 'pending'))
            ->assertOk()->assertJsonPath('data.status', 'pending');
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $unknown = PaymentAttempt::factory()->make(['amount' => 1000, 'order_id' => 'ORDER-ASING']);
        $this->postJson('/api/v1/payments/midtrans/notification', $this->notification($unknown))
            ->assertOk();
        $this->assertSame(0, $invoice->payments()->count());
    }
    public function test_invoice_list_shows_active_online_payment(): void {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        $invoice = Invoice::factory()->create(['member_id' => $member->id, 'amount' => 300000]);
        PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 300000, 'order_id' => 'INV-AKTIF-1',
        ]);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/invoices')
            ->assertOk()
            ->assertJsonPath('data.0.online_payment.order_id', 'INV-AKTIF-1');
    }
}
