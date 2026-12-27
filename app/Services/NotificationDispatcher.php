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
        // Klaim yang ditinggal proses mati lebih dari 15 menit
        // dikembalikan ke antrean supaya tidak menggantung.
        NotificationOutbox::query()
            ->where('status', 'sending')
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'pending']);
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
        // Klaim atomik: hanya satu pengirim yang memenangkan baris
        // ini, pengirim lain melewatinya.
        $claimed = NotificationOutbox::query()
            ->whereKey($item->id)
            ->where('status', 'pending')
            ->update(['status' => 'sending']);
        if ($claimed === 0) { return 'skipped'; }
        $item->refresh();
        if ($item->channel === 'whatsapp' && ! $this->whatsapp->configured()) {
            // Belum berlangganan API: antrean dibiarkan menunggu, bukan gagal.
            $item->update(['status' => 'pending']);
            return 'skipped';
        }
        try {
            if ($item->channel === 'email') {
                Mail::to($item->recipient)->send(new MemberNotificationMail($item));
            } elseif ($item->channel === 'whatsapp') {
                $this->whatsapp->send($item->recipient, $item->message);
            } else {
                $item->update(['status' => 'pending']);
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
