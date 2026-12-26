<?php
namespace App\Console\Commands;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;
class SendNotifications extends Command {
    protected $signature = 'gym:kirim-notifikasi {--limit=50 : Jumlah antrean maksimal sekali jalan}';
    protected $description = 'Kirim antrean notifikasi email dan WhatsApp yang sudah waktunya';
    public function handle(NotificationDispatcher $dispatcher): int {
        $result = $dispatcher->dispatchDue((int) $this->option('limit'));
        $this->info(sprintf(
            'Notifikasi terkirim %d, gagal dicoba %d, dilewati %d.',
            $result['sent'], $result['failed'], $result['skipped']
        ));
        return self::SUCCESS;
    }
}
