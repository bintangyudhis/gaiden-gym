<?php
namespace App\Services;
use App\Models\Member;
use App\Models\NotificationOutbox;
class NotificationService {
    /** Antrekan pesan sekali saja per dedupe_key, aman dipanggil berulang. */
    public function queue(Member $member, string $template, string $message, string $dedupeKey, string $channel = 'whatsapp'): ?NotificationOutbox {
        $recipient = $channel === 'email' ? $member->email : $member->phone;
        if (! $recipient && $channel !== 'email' && $member->email) {
            // Member tanpa nomor WhatsApp tetap menerima lewat email.
            $channel = 'email';
            $recipient = $member->email;
        }
        if (! $recipient) { return null; }
        return NotificationOutbox::firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            ['member_id'=>$member->id,'channel'=>$channel,'recipient'=>$recipient,
             'template'=>$template,'message'=>$message,'status'=>'pending']
        );
    }
    public function pending(int $limit = 50) {
        return NotificationOutbox::pending()->with('member:id,name,member_code')
            ->oldest('id')->limit(max(1,$limit))->get();
    }
    public function markSent(NotificationOutbox $item): NotificationOutbox {
        if ($item->status !== 'sent') { $item->update(['status'=>'sent','sent_at'=>now()]); }
        return $item->refresh();
    }
}
