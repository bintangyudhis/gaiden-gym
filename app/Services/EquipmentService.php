<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class EquipmentService
{
    /** Alat yang perawatannya jatuh tempo dalam N hari ke depan, termasuk yang sudah lewat. */
    public function dueForMaintenance(int $withinDays = 14): Collection
    {
        $limit = now()->addDays(max(0, $withinDays))->startOfDay();

        return Equipment::query()->where('status', '!=', 'retired')->orderBy('name')->get()
            ->filter(fn (Equipment $e) => ($due = $e->nextMaintenanceDue()) === null || $due->lte($limit))
            ->values();
    }

    public function startMaintenance(Equipment $equipment): Equipment
    {
        if ($equipment->status === 'retired') {
            throw new InvalidArgumentException('Alat ini sudah tidak dipakai lagi.');
        }
        $equipment->update(['status' => 'maintenance']);

        return $equipment->refresh();
    }

    /** Selesai dirawat: catat tanggalnya dan alat siap dipakai lagi. */
    public function finishMaintenance(Equipment $equipment, ?string $date = null): Equipment
    {
        if ($equipment->status === 'retired') {
            throw new InvalidArgumentException('Alat ini sudah tidak dipakai lagi.');
        }
        $day = $date ? Carbon::parse($date) : now();
        if ($day->isFuture() && ! $day->isToday()) {
            throw new InvalidArgumentException('Tanggal perawatan tidak boleh di masa depan.');
        }
        $equipment->update(['status' => 'available', 'last_maintained_at' => $day->toDateString()]);

        return $equipment->refresh();
    }

    public function markBroken(Equipment $equipment, ?string $note = null): Equipment
    {
        if ($equipment->status === 'retired') {
            throw new InvalidArgumentException('Alat ini sudah tidak dipakai lagi.');
        }
        $equipment->update(['status' => 'broken'] + ($note ? ['note' => $note] : []));

        return $equipment->refresh();
    }

    public function retire(Equipment $equipment): Equipment
    {
        $equipment->update(['status' => 'retired']);

        return $equipment->refresh();
    }
}
