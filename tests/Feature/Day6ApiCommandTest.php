<?php

namespace Tests\Feature;

use App\Models\ClosureDay;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day6ApiCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_equipment_and_closure_api(): void
    {
        Equipment::factory()->create(['code' => 'TM-01', 'name' => 'Treadmill', 'note' => 'catatan internal']);
        Equipment::factory()->create(['code' => 'OLD-01', 'name' => 'Alat pensiun', 'status' => 'retired']);
        ClosureDay::factory()->create(['closed_on' => now()->addDays(4)->toDateString(), 'name' => 'Libur bersama']);
        ClosureDay::factory()->create(['closed_on' => now()->subDays(4)->toDateString(), 'name' => 'Libur lama']);

        $this->getJson('/api/v1/equipment')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'TM-01')
            ->assertJsonMissing(['note' => 'catatan internal']);
        $this->getJson('/api/v1/closure-days')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Libur bersama');
    }

    public function test_commands_equipment_maintenance_and_closure_days(): void
    {
        Equipment::factory()->create([
            'code' => 'TM-99', 'name' => 'Treadmill lama',
            'last_maintained_at' => now()->subDays(120)->toDateString(),
            'maintenance_interval_days' => 90,
        ]);
        $this->artisan('gym:perawatan-alat')->assertExitCode(0)
            ->expectsOutputToContain('TM-99');
        $this->artisan('gym:perawatan-alat', ['--hari' => 'abc'])->assertExitCode(1);

        $date = now()->addDays(6)->toDateString();
        $this->artisan('gym:hari-libur', ['--tambah' => $date, '--nama' => 'Libur bersama'])
            ->assertExitCode(0)->expectsOutputToContain('ditetapkan');
        $this->assertTrue(ClosureDay::isClosedOn($date));
        $this->artisan('gym:hari-libur')->assertExitCode(0)
            ->expectsOutputToContain('Libur bersama');
        $this->artisan('gym:hari-libur', ['--tambah' => $date])->assertExitCode(1);
    }

    public function test_monthly_report_counts_equipment_and_closure(): void
    {
        Equipment::factory()->create(['status' => 'broken']);
        ClosureDay::factory()->create(['closed_on' => now()->toDateString()]);
        $this->artisan('gym:laporan')->assertExitCode(0)
            ->expectsOutputToContain('Alat rusak: 1')
            ->expectsOutputToContain('Hari libur bulan ini: 1');
    }
}
