<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\PaymentAttempt;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;
class Day7MidtransServiceTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        config(['services.midtrans.server_key' => 'SB-Mid-server-tes',
                'services.midtrans.client_key' => 'SB-Mid-client-tes',
                'services.midtrans.is_production' => false]);
    }
    public function test_create_attempt_calls_snap_and_reuses_active_attempt(): void {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'snap-token-1',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-1',
        ])]);
        $invoice = Invoice::factory()->create(['amount' => 300000]);
        $service = app(MidtransService::class);
        $attempt = $service->createAttempt($invoice);
        $this->assertSame('snap-token-1', $attempt->snap_token);
        $this->assertSame(300000, $attempt->amount);
        $this->assertStringStartsWith($invoice->number.'-', $attempt->order_id);
        $again = $service->createAttempt($invoice->refresh());
        $this->assertSame($attempt->id, $again->id);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) =>
            $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['transaction_details']['gross_amount'] === 300000);
    }
    public function test_create_attempt_rejects_paid_invoice_and_missing_key(): void {
        $invoice = Invoice::factory()->create(['amount' => 100000, 'status' => 'paid']);
        $invoice->payments()->create([
            'member_id' => $invoice->member_id, 'reference' => 'LUNAS-1',
            'amount' => 100000, 'method' => 'tunai', 'status' => 'confirmed', 'paid_at' => now(),
        ]);
        $this->expectException(InvalidArgumentException::class);
        app(MidtransService::class)->createAttempt($invoice->refresh());
    }
    public function test_create_attempt_without_server_key_fails_cleanly(): void {
        config(['services.midtrans.server_key' => null]);
        $invoice = Invoice::factory()->create(['amount' => 100000]);
        $this->expectException(RuntimeException::class);
        app(MidtransService::class)->createAttempt($invoice);
    }
    public function test_signature_and_status_mapping(): void {
        $service = app(MidtransService::class);
        $payload = ['order_id' => 'INV-1-abc', 'status_code' => '200', 'gross_amount' => '300000.00'];
        $payload['signature_key'] = hash('sha512', 'INV-1-abc'.'200'.'300000.00'.'SB-Mid-server-tes');
        $this->assertTrue($service->validSignature($payload));
        $payload['gross_amount'] = '1000.00';
        $this->assertFalse($service->validSignature($payload));
        $this->assertSame('settled', $service->mapStatus(['transaction_status' => 'settlement']));
        $this->assertSame('settled', $service->mapStatus(['transaction_status' => 'capture', 'fraud_status' => 'accept']));
        $this->assertSame('failed', $service->mapStatus(['transaction_status' => 'capture', 'fraud_status' => 'deny']));
        $this->assertSame('pending', $service->mapStatus(['transaction_status' => 'pending']));
        $this->assertSame('expired', $service->mapStatus(['transaction_status' => 'expire']));
        $this->assertSame('cancelled', $service->mapStatus(['transaction_status' => 'cancel']));
    }
    public function test_apply_settlement_records_payment_once(): void {
        $invoice = Invoice::factory()->create(['amount' => 300000]);
        $attempt = PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 300000, 'order_id' => 'INV-TES-1',
        ]);
        $payload = ['transaction_status' => 'settlement', 'gross_amount' => '300000.00', 'payment_type' => 'qris'];
        $service = app(MidtransService::class);
        $service->applyResult($attempt, $payload);
        $service->applyResult($attempt->refresh(), $payload);
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame('settled', $attempt->refresh()->status);
        $this->assertNotNull($attempt->settled_at);
        $this->assertDatabaseHas('notification_outbox', ['dedupe_key' => 'bukti-bayar:INV-TES-1']);
    }
    public function test_apply_pending_does_not_mark_paid(): void {
        $invoice = Invoice::factory()->create(['amount' => 300000]);
        $attempt = PaymentAttempt::factory()->create(['invoice_id' => $invoice->id, 'amount' => 300000]);
        app(MidtransService::class)->applyResult($attempt, [
            'transaction_status' => 'pending', 'gross_amount' => '300000.00', 'payment_type' => 'bank_transfer',
        ]);
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $this->assertSame(0, $invoice->payments()->count());
        $this->assertSame('pending', $attempt->refresh()->status);
    }
}
