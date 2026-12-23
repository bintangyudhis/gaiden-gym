<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\NotificationOutbox;
use App\Services\NotificationService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Day4CommandTest extends TestCase {
    use RefreshDatabase;
    public function test_record_payment_command_and_queue(): void {
        $invoice = Invoice::factory()->create(['amount'=>120000]);
        $this->artisan('gym:catat-pembayaran', ['nomor'=>$invoice->number,'jumlah'=>120000,'--metode'=>'tunai'])
            ->expectsOutputToContain('Sisa invoice Rp0')->assertSuccessful();
        $this->artisan('gym:catat-pembayaran', ['nomor'=>'TIDAK-ADA','jumlah'=>1000])->assertFailed();
        $this->artisan('gym:antrean-notifikasi')->expectsOutputToContain('1 notifikasi menunggu')->assertSuccessful();
        $item = NotificationOutbox::firstOrFail();
        $this->artisan('gym:antrean-notifikasi', ['--tandai-terkirim'=>$item->id])->assertSuccessful();
        $this->assertSame('sent', $item->refresh()->status);
    }
    public function test_notification_dedupe_and_payment_report(): void {
        $invoice = Invoice::factory()->create(['amount'=>100000]);
        $member = $invoice->member;
        $service = app(NotificationService::class);
        $service->queue($member, 'bukti_bayar', 'Halo', 'kunci-1');
        $service->queue($member, 'bukti_bayar', 'Halo lagi', 'kunci-1');
        $this->assertSame(1, NotificationOutbox::count());
        $this->artisan('gym:catat-pembayaran', ['nomor'=>$invoice->number,'jumlah'=>40000,'--metode'=>'qris'])->assertSuccessful();
        $rows = app(ReportService::class)->paymentsByMethod();
        $this->assertSame(40000, $rows[0]['total']);
        $this->assertSame('qris', $rows[0]['method']);
    }
}
