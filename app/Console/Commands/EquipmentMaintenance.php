<?php

namespace App\Console\Commands;

use App\Services\EquipmentService;
use Illuminate\Console\Command;

class EquipmentMaintenance extends Command
{
    protected $signature = 'gym:perawatan-alat {--hari=14 : Tampilkan yang jatuh tempo dalam sekian hari}';

    protected $description = 'Tampilkan alat gym yang perawatannya jatuh tempo atau sudah lewat';

    public function handle(EquipmentService $service): int
    {
        $days = filter_var($this->option('hari'), FILTER_VALIDATE_INT);
        if ($days === false || $days < 0 || $days > 365) {
            $this->error('Opsi --hari harus angka 0 sampai 365.');

            return self::FAILURE;
        }
        $due = $service->dueForMaintenance($days);
        $this->info("Perawatan alat jatuh tempo dalam {$days} hari: {$due->count()} alat");
        if ($due->isEmpty()) {
            $this->line('Semua alat masih dalam jadwal perawatan.');

            return self::SUCCESS;
        }
        foreach ($due as $equipment) {
            $this->line(sprintf(
                '%s %s (%s, %s) perawatan berikutnya %s',
                $equipment->code,
                $equipment->name,
                $equipment->statusLabel(),
                $equipment->location ?? 'lokasi belum dicatat',
                $equipment->nextMaintenanceDue()?->toDateString() ?? 'belum pernah dicatat',
            ));
        }

        return self::SUCCESS;
    }
}
