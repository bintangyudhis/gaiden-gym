<?php
namespace App\Mail;
use App\Models\NotificationOutbox;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
/** Email notifikasi member, isi sama persis dengan pesan di antrean. */
class MemberNotificationMail extends Mailable {
    use Queueable, SerializesModels;
    public function __construct(public NotificationOutbox $item) {}
    public function envelope(): Envelope {
        $subject = match ($this->item->template) {
            'bukti_bayar' => 'Bukti pembayaran Gaiden Gym',
            'pengingat_membership' => 'Pengingat membership Gaiden Gym',
            'pengingat_pt' => 'Pengingat sesi personal training Gaiden Gym',
            default => 'Notifikasi Gaiden Gym',
        };
        return new Envelope(subject: $subject);
    }
    public function content(): Content {
        return new Content(view: 'emails.member-notification');
    }
}
