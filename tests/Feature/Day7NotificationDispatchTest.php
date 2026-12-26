<?php
namespace Tests\Feature;
use App\Mail\MemberNotificationMail;
use App\Models\Member;
use App\Models\NotificationOutbox;
use App\Services\NotificationService;
use App\Services\NotificationDispatcher;
use App\Services\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class Day7NotificationDispatchTest extends TestCase {
    use RefreshDatabase;
    public function test_email_notification_is_sent_and_marked(): void {
        Mail::fake();
        $item = NotificationOutbox::factory()->create([
            'channel' => 'email', 'recipient' => 'member@contoh.test',
        ]);
        $result = app(NotificationDispatcher::class)->dispatchDue();
        $this->assertSame(['sent' => 1, 'failed' => 0, 'skipped' => 0], $result);
        Mail::assertSent(MemberNotificationMail::class,
            fn ($mail) => $mail->hasTo('member@contoh.test'));
        $this->assertSame('sent', $item->refresh()->status);
        $this->assertNotNull($item->sent_at);
    }
    public function test_whatsapp_notification_posts_normalized_number(): void {
        config(['services.whatsapp.api_url' => 'https://api.whatsapp.test/send',
                'services.whatsapp.api_token' => 'token-wa-tes']);
        Http::fake(['api.whatsapp.test/*' => Http::response(['status' => true])]);
        $item = NotificationOutbox::factory()->create([
            'channel' => 'whatsapp', 'recipient' => '0812-3456-7890',
            'message' => 'Invoice sudah lunas.',
        ]);
        $result = app(NotificationDispatcher::class)->dispatchDue();
        $this->assertSame(1, $result['sent']);
        Http::assertSent(fn ($request) =>
            $request->url() === 'https://api.whatsapp.test/send'
            && $request['target'] === '6281234567890'
            && $request['message'] === 'Invoice sudah lunas.'
            && $request->hasHeader('Authorization', 'token-wa-tes'));
        $this->assertSame('sent', $item->refresh()->status);
    }
    public function test_whatsapp_waits_when_api_not_configured(): void {
        config(['services.whatsapp.api_url' => null, 'services.whatsapp.api_token' => null]);
        $item = NotificationOutbox::factory()->create(['channel' => 'whatsapp']);
        $result = app(NotificationDispatcher::class)->dispatchDue();
        $this->assertSame(['sent' => 0, 'failed' => 0, 'skipped' => 1], $result);
        $this->assertSame('pending', $item->refresh()->status);
        $this->assertSame(0, $item->attempts);
    }
    public function test_failure_records_attempt_and_backoff_then_gives_up(): void {
        config(['services.whatsapp.api_url' => 'https://api.whatsapp.test/send',
                'services.whatsapp.api_token' => 'token-wa-tes']);
        Http::fake(['api.whatsapp.test/*' => Http::response(['status' => false], 500)]);
        $item = NotificationOutbox::factory()->create([
            'channel' => 'whatsapp', 'attempts' => NotificationOutbox::MAX_ATTEMPTS - 1,
        ]);
        $result = app(NotificationDispatcher::class)->dispatchDue();
        $this->assertSame(1, $result['failed']);
        $item->refresh();
        $this->assertSame('failed', $item->status);
        $this->assertSame(NotificationOutbox::MAX_ATTEMPTS, $item->attempts);
        $this->assertNotNull($item->last_error);
    }
    public function test_not_yet_due_retry_is_skipped(): void {
        Mail::fake();
        NotificationOutbox::factory()->create([
            'channel' => 'email', 'recipient' => 'member@contoh.test',
            'attempts' => 1, 'next_retry_at' => now()->addHour(),
        ]);
        $result = app(NotificationDispatcher::class)->dispatchDue();
        $this->assertSame(['sent' => 0, 'failed' => 0, 'skipped' => 0], $result);
        Mail::assertNothingSent();
    }
    public function test_phone_normalization(): void {
        $sender = app(WhatsAppSender::class);
        $this->assertSame('6281234567890', $sender->normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', $sender->normalize('+62 812 3456 7890'));
    }
    public function test_queue_falls_back_to_email_without_phone(): void {
        $member = Member::factory()->create(['phone' => null, 'email' => 'tanpa-wa@contoh.test']);
        $item = app(NotificationService::class)->queue($member, 'bukti_bayar', 'Lunas.', 'fallback-1');
        $this->assertNotNull($item);
        $this->assertSame('email', $item->channel);
        $this->assertSame('tanpa-wa@contoh.test', $item->recipient);
    }
}
