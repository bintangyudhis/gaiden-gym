<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\PersonalTrainingSession;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day5PersonalTrainingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_trainers_and_member_books_pt_session(): void
    {
        $trainer = Trainer::factory()->create(['name' => 'Raka Pradana']);
        Trainer::factory()->create(['is_active' => false]);
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Membership::factory()->create(['member_id' => $member->id]);

        $this->getJson('/api/v1/trainers')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Raka Pradana');

        $when = now()->addDay()->setTime(17, 0)->format('Y-m-d H:i');
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/pt-sessions', [
            'trainer_id' => $trainer->id, 'scheduled_at' => $when, 'focus' => 'Squat',
        ])->assertCreated()
            ->assertJsonPath('data.status_label', 'Terjadwal')
            ->assertJsonPath('data.trainer', 'Raka Pradana');

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/pt-sessions')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_member_cancels_own_session_only(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        $own = PersonalTrainingSession::factory()->create(['member_id' => $member->id]);
        $other = PersonalTrainingSession::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/me/pt-sessions/'.$other->id)->assertNotFound();
        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/me/pt-sessions/'.$own->id)->assertOk();
        $this->assertSame('cancelled', $own->refresh()->status);
    }

    public function test_schedule_and_reminder_commands(): void
    {
        $session = PersonalTrainingSession::factory()->create([
            'scheduled_at' => now()->addDay()->setTime(17, 0),
        ]);

        $this->artisan('gym:jadwal-pt', ['--tanggal' => now()->addDay()->toDateString()])
            ->expectsOutputToContain($session->member->name)
            ->assertExitCode(0);
        $this->artisan('gym:pengingat-pt')
            ->expectsOutputToContain($session->trainer->name)
            ->assertExitCode(0);
        $this->artisan('gym:jadwal-pt', ['--tanggal' => '24-12-2026'])
            ->assertExitCode(1);
    }
}
