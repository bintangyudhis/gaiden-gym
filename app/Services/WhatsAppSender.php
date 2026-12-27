<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
/**
 * Pengirim WhatsApp lewat API HTTP pihak ketiga. Format kirim mengikuti
 * pola umum layanan sejenis Fonnte: POST target dan message dengan
 * header Authorization berisi token perangkat.
 */
class WhatsAppSender {
    public function configured(): bool {
        return (string) config('services.whatsapp.api_url') !== ''
            && (string) config('services.whatsapp.api_token') !== '';
    }
    /** Ubah nomor lokal 08xx menjadi format internasional 62xx. */
    public function normalize(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }
        return $digits;
    }
    public function send(string $phone, string $message): void {
        if (! $this->configured()) {
            throw new RuntimeException('API WhatsApp belum dikonfigurasi.');
        }
        $response = Http::withHeaders([
                'Authorization' => (string) config('services.whatsapp.api_token'),
            ])->acceptJson()->timeout(15)
            ->post((string) config('services.whatsapp.api_url'), [
                'target' => $this->normalize($phone),
                'message' => $message,
            ]);
        if (! $response->successful()) {
            throw new RuntimeException('API WhatsApp menolak kiriman, status '.$response->status().'.');
        }
        // Sebagian penyedia membalas 200 dengan status false di
        // badan JSON, itu tetap kegagalan, bukan terkirim.
        if ($response->json('status') === false) {
            throw new RuntimeException('API WhatsApp menolak kiriman: '
                .($response->json('message') ?: $response->json('reason') ?: 'tanpa alasan').'.');
        }
    }
}
