<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\NotificationOutbox;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;
class Day4PaymentTest extends TestCase {
    use RefreshDatabase;
    public function test_partial_payments_then_full_marks_invoice_paid(): void {
        $invoice = Invoice::factory()->create(['amount'=>300000]);
        $service = app(PaymentService::class);
        $service->record($invoice, 100000, 'tunai', 'REF-1');
        $this->assertSame(200000, $invoice->refresh()->balance());
        $this->assertSame('Dicicil', $invoice->statusLabel());
        $service->record($invoice, 200000, 'qris', 'REF-2');
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame(0, $invoice->balance());
        $this->assertSame(2, NotificationOutbox::count());
    }
    public function test_same_reference_is_idempotent_and_overpay_rejected(): void {
        $invoice = Invoice::factory()->create(['amount'=>100000]);
        $service = app(PaymentService::class);
        $a = $service->record($invoice, 50000, 'transfer', 'REF-SAMA');
        $b = $service->record($invoice, 50000, 'transfer', 'REF-SAMA');
        $this->assertSame($a->id, $b->id);
        $this->assertSame(50000, $invoice->refresh()->balance());
        $this->expectException(InvalidArgumentException::class);
        $service->record($invoice, 60000, 'transfer', 'REF-LEBIH');
    }
    public function test_refund_reopens_paid_invoice(): void {
        $invoice = Invoice::factory()->create(['amount'=>100000]);
        $service = app(PaymentService::class);
        $payment = $service->record($invoice, 100000, 'transfer', 'REF-LUNAS');
        $this->assertSame('paid', $invoice->refresh()->status);
        $service->refund($payment);
        $this->assertSame('unpaid', $invoice->refresh()->status);
        $this->assertSame(100000, $invoice->balance());
    }
}
