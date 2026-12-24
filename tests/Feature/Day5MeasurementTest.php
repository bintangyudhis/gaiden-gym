<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\Member;
use App\Services\MeasurementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day5MeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_bmi_and_label(): void
    {
        $m = BodyMeasurement::factory()->create(['weight_kg' => 70.5, 'height_cm' => 170]);
        $this->assertSame(24.4, $m->bmi());
        $this->assertSame('Normal', $m->bmiLabel());
        $noHeight = BodyMeasurement::factory()->create([
            'member_id' => Member::factory()->create()->id, 'height_cm' => null,
        ]);
        $this->assertNull($noHeight->bmi());
        $this->assertNull($noHeight->bmiLabel());
    }

    public function test_record_same_day_corrects_and_progress_counts_change(): void
    {
        $member = Member::factory()->create();
        $service = app(MeasurementService::class);
        $service->record($member, [
            'measured_on' => now()->subDays(30)->toDateString(),
            'weight_kg' => 75, 'height_cm' => 170,
        ]);
        $service->record($member, ['weight_kg' => 72.5, 'height_cm' => 170]);
        $service->record($member, ['weight_kg' => 72, 'height_cm' => 170]);

        $this->assertSame(2, BodyMeasurement::count());
        $progress = $service->progress($member);
        $this->assertSame(2, $progress['count']);
        $this->assertSame(-3.0, $progress['weight_change_kg']);
        $this->assertSame('Normal', $progress['latest_bmi_label']);
    }

    public function test_record_rejects_future_date_and_out_of_range(): void
    {
        $member = Member::factory()->create();
        $service = app(MeasurementService::class);
        try {
            $service->record($member, [
                'measured_on' => now()->addDay()->toDateString(), 'weight_kg' => 70,
            ]);
            $this->fail('Tanggal masa depan harus ditolak.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(InvalidArgumentException::class);
        $service->record($member, ['weight_kg' => 500]);
    }
}
