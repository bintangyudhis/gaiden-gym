<?php

namespace App\Console\Commands;

use App\Models\ClosureDay;
use App\Services\ClosureService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ClosureDays extends Command
{
    protected $signature = 'gym:hari-libur {--tambah= : Tetapkan hari libur, format YYYY-MM-DD} {--nama= : Alasan libur, wajib bersama --tambah}';

    protected $description = 'Tampilkan hari libur mendatang atau tetapkan hari libur baru';

    public function handle(ClosureService $service): int
    {
        $add = $this->option('tambah');
        if ($add) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $add)) {
                $this->error('Format --tambah harus YYYY-MM-DD, contoh 2027-01-01.');

                return self::FAILURE;
            }
            if (! $this->option('nama')) {
                $this->error('Opsi --nama wajib diisi bersama --tambah.');

                return self::FAILURE;
            }
            try {
                $result = $service->close((string) $add, (string) $this->option('nama'));
            } catch (InvalidArgumentException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
            $this->info(sprintf(
                'Hari libur %s (%s) ditetapkan. Booking kelas dibatalkan: %d, sesi personal training dibatalkan: %d.',
                $result['closure']->closed_on->toDateString(),
                $result['closure']->name,
                $result['bookings_cancelled'],
                $result['pt_cancelled'],
            ));

            return self::SUCCESS;
        }
        $days = ClosureDay::query()->upcoming()->get();
        $this->info('Hari libur mendatang: '.$days->count());
        if ($days->isEmpty()) {
            $this->line('Tidak ada hari libur terjadwal.');

            return self::SUCCESS;
        }
        foreach ($days as $day) {
            $this->line($day->closed_on->toDateString().' '.$day->name.($day->note ? ' ('.$day->note.')' : ''));
        }

        return self::SUCCESS;
    }
}
