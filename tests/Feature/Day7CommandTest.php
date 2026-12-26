<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\NotificationOutbox;
use App\Models\PaymentAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class Day7CommandTest extends TestCase {
    use RefreshDatabase;
    public function test_send_notifications_command(): void {
        Mail::fake();
        NotificationOutbox::factory()->create([
            'channel' => 'email', 'recipient' => 'member@contoh.test',
        ]);
        $this->artisan('gym:kirim-notifikasi')
            ->expectsOutputToContain('terkirim 1')
            ->assertExitCode(0);
        Mail::assertSentCount(1);
    }
    public function test_reconcile_command_settles_from_status_api(): void {
        config(['services.midtrans.server_key' => 'SB-Mid-server-tes',
                'services.midtrans.is_production' => false]);
        $invoice = Invoice::factory()->create(['amount' => 300000]);
        $attempt = PaymentAttempt::factory()->create([
            'invoice_id' => $invoice->id, 'amount' => 300000, 'order_id' => 'INV-REKON-1',
        ]);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([
            'order_id' => 'INV-REKON-1', 'transaction_status' => 'settlement',
            'gross_amount' => '300000.00', 'payment_type' => 'bank_transfer',
            'status_code' => '200',
        ])]);
        $this->artisan('gym:cek-pembayaran')
            ->expectsOutputToContain('1 lunas')
            ->assertExitCode(0);
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame('settled', $attempt->refresh()->status);
    }
    public function test_reconcile_command_without_key_fails_honestly(): void {
        config(['services.midtrans.server_key' => null]);
        $this->artisan('gym:cek-pembayaran')->assertExitCode(1);
    }
}
