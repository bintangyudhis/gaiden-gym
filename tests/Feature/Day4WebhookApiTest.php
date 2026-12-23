<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Day4WebhookApiTest extends TestCase {
    use RefreshDatabase;
    private function signed(array $payload, string $secret = 'rahasia-tes') {
        $body = json_encode($payload);
        return $this->call('POST', '/api/v1/payments/webhook', [], [], [],
            ['CONTENT_TYPE'=>'application/json','HTTP_X_GAIDEN_SIGNATURE'=>hash_hmac('sha256',$body,$secret)], $body);
    }
    public function test_webhook_requires_valid_signature_and_is_idempotent(): void {
        config(['services.payment.webhook_secret'=>'rahasia-tes']);
        $invoice = Invoice::factory()->create(['amount'=>150000]);
        $payload = ['invoice_number'=>$invoice->number,'reference'=>'GW-1','amount'=>150000,'gateway'=>'contoh'];
        $this->signed($payload, 'salah')->assertUnauthorized();
        $this->signed($payload)->assertOk()->assertJsonPath('data.invoice_status','paid');
        $this->signed($payload)->assertOk();
        $this->assertSame(1, $invoice->payments()->count());
    }
    public function test_member_sees_only_own_payments_and_balance(): void {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id'=>$user->id]);
        $invoice = Invoice::factory()->create(['member_id'=>$member->id,'amount'=>200000]);
        app(PaymentService::class)->record($invoice, 50000, 'tunai', 'REF-API');
        Invoice::factory()->create();
        $this->getJson('/api/v1/me/payments')->assertUnauthorized();
        $this->actingAs($user,'sanctum')->getJson('/api/v1/me/payments')
            ->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.reference','REF-API');
        $this->actingAs($user,'sanctum')->getJson('/api/v1/me/invoices')
            ->assertOk()->assertJsonPath('data.0.balance',150000)
            ->assertJsonPath('data.0.paid_amount',50000);
    }
}
