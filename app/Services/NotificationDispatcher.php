<?php
namespace App\Services;
use App\Mail\MemberNotificationMail;
use App\Models\NotificationOutbox;
use Illuminate\Support\Facades\Mail;
use Throwable;
/**
 * Mengirim antrean notifikasi sungguhan: email lewat Laravel Mail,
 * WhatsApp lewat API terkonfigurasi. Kegagalan dicatat dan dicoba lagi
 * dengan jeda bertambah sampai batas percobaan, lalu ditandai gagal
 * supaya terlihat di panel dan tidak hilang diam-diam.
 */
class NotificationDispatcher {
    public function __construct(private WhatsAppSender $whatsapp) {}
    /** @return array{sent:int,failed:int,skipped:int} */
    public function dispatchDue(int $limit = 50): array {
        $result = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        $items = NotificationOutbox::due()->oldest('id')->limit(max(1, $limit))->get();
        foreach ($items as $item) {
            $outcome = $this->dispatchOne($item);
            $result[$outcome]++;
        }
        return $result;
    }
    /** @return 'sent'|'failed'|'skipped' */
    public function dispatchOne(NotificationOutbox $item): string {
        if ($item->status !== 'pending') { return 'skipped'; }
        if ($item->channel === 'whatsapp' && ! $this->whatsapp->configured()) {
            // Belum berlangganan API: antrean dibiarkan menunggu, bukan gagal.
            return 'skipped';
        }
        try {
            if ($item->channel === 'email') {
                Mail::to($item->recipient)->send(new MemberNotificationMail($item));
            } elseif ($item->channel === 'whatsapp') {
                $this->whatsapp->send($item->recipient, $item->message);
            } else {
                return 'skipped';
            }
        } catch (Throwable $e) {
            $attempts = $item->attempts + 1;
            $item->update([
                'attempts' => $attempts,
                'last_error' => mb_substr($e->getMessage(), 0, 500),
                'status' => $attempts >= NotificationOutbox::MAX_ATTEMPTS ? 'failed' : 'pending',
                // Jeda 5, 10, 20, 40 menit supaya layanan tujuan tidak dibanjiri.
                'next_retry_at' => now()->addMinutes(5 * (2 ** ($attempts - 1))),
            ]);
            return 'failed';
        }
        $item->update([
            'status' => 'sent', 'sent_at' => now(),
            'attempts' => $item->attempts + 1, 'last_error' => null, 'next_retry_at' => null,
        ]);
        return 'sent';
    }
}
