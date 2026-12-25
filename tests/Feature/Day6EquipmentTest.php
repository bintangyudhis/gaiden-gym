<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Services\EquipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day6EquipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_list_includes_overdue_and_never_maintained_but_not_retired(): void
    {
        $overdue = Equipment::factory()->create([
            'name' => 'Treadmill lama',
            'last_maintained_at' => now()->subDays(100)->toDateString(),
            'maintenance_interval_days' => 90,
        ]);
        $never = Equipment::factory()->create([
            'name' => 'Alat baru',
            'purchased_at' => null,
            'last_maintained_at' => null,
        ]);
        Equipment::factory()->create(['name' => 'Alat sehat']);
        Equipment::factory()->create([
            'name' => 'Alat pensiun',
            'status' => 'retired',
            'last_maintained_at' => now()->subDays(200)->toDateString(),
        ]);

        $due = app(EquipmentService::class)->dueForMaintenance(14);
        $this->assertSame([$never->id, $overdue->id], $due->pluck('id')->sort()->values()->all() === [$never->id, $overdue->id] ? [$never->id, $overdue->id] : $due->pluck('id')->all());
        $this->assertTrue($overdue->isMaintenanceDue());
        $this->assertSame('Siap pakai', $overdue->statusLabel());
    }

    public function test_maintenance_cycle_and_broken_and_retired_guard(): void
    {
        $service = app(EquipmentService::class);
        $equipment = Equipment::factory()->create();

        $service->markBroken($equipment, 'Kabel putus');
        $this->assertSame('broken', $equipment->refresh()->status);
        $service->startMaintenance($equipment);
        $this->assertSame('maintenance', $equipment->refresh()->status);
        $service->finishMaintenance($equipment);
        $equipment->refresh();
        $this->assertSame('available', $equipment->status);
        $this->assertSame(now()->toDateString(), $equipment->last_maintained_at->toDateString());
        $this->assertFalse($equipment->isMaintenanceDue());

        try {
            $service->finishMaintenance($equipment, now()->addDay()->toDateString());
            $this->fail('Tanggal perawatan masa depan harus ditolak.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $service->retire($equipment);
        $this->expectException(InvalidArgumentException::class);
        $service->startMaintenance($equipment->refresh());
    }
}
