<?php
namespace App\Console\Commands;
use App\Models\NotificationOutbox;
use App\Services\NotificationService;
use Illuminate\Console\Command;
class NotificationQueue extends Command {
    protected $signature = 'gym:antrean-notifikasi {--tandai-terkirim= : ID antrean yang sudah dikirim manual}';
    protected $description = 'Lihat antrean notifikasi yang menunggu dikirim ke WhatsApp atau email';
    public function handle(NotificationService $service): int {
        $id = $this->option('tandai-terkirim');
        if ($id) {
            $item = NotificationOutbox::find((int) $id);
            if (! $item) { $this->error('Antrean tidak ditemukan.'); return self::FAILURE; }
            $service->markSent($item);
            $this->info('Antrean '.$item->id.' ditandai terkirim.');
            return self::SUCCESS;
        }
        $items = $service->pending();
        if ($items->isEmpty()) { $this->info('Tidak ada antrean notifikasi.'); return self::SUCCESS; }
        foreach ($items as $item) {
            $this->line(sprintf('#%d [%s] %s ke %s: %s', $item->id, $item->channel, $item->template, $item->recipient, $item->message));
        }
        $this->info($items->count().' notifikasi menunggu dikirim.');
        return self::SUCCESS;
    }
}
