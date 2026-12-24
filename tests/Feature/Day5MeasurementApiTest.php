<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day5MeasurementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_records_and_reads_own_measurements(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);

        $this->getJson('/api/v1/me/measurements')->assertUnauthorized();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/measurements', [
            'weight_kg' => 72.5, 'height_cm' => 170, 'body_fat_percent' => 20.1,
        ])->assertCreated()
            ->assertJsonPath('data.bmi', 25.1)
            ->assertJsonPath('data.bmi_label', 'Berlebih');

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/measurements')
            ->assertOk()
            ->assertJsonPath('progress.count', 1)
            ->assertJsonPath('data.0.weight_kg', 72.5);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/measurements', [
            'weight_kg' => 999,
        ])->assertUnprocessable();
        $this->assertSame(1, BodyMeasurement::count());
    }

    public function test_member_cannot_delete_other_members_measurement(): void
    {
        $user = User::factory()->create();
        Member::factory()->create(['user_id' => $user->id]);
        $other = BodyMeasurement::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/me/measurements/'.$other->id)
            ->assertNotFound();
        $this->assertSame(1, BodyMeasurement::count());
    }

    public function test_progress_command(): void
    {
        $member = Member::factory()->create();
        BodyMeasurement::factory()->create(['member_id' => $member->id]);

        $this->artisan('gym:progres-member', ['kode' => $member->member_code])
            ->expectsOutputToContain('Progres '.$member->name)
            ->assertExitCode(0);
        $this->artisan('gym:progres-member', ['kode' => 'GG-999999'])
            ->assertExitCode(1);
    }
}
