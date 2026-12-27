<?php

namespace Tests\Feature;

use App\Models\GymClass;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day2ApiTest extends TestCase
{
    use RefreshDatabase;

    private function memberUser(): array
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Membership::factory()->create(['member_id' => $member->id]);

        return [$user, $member];
    }

    public function test_booking_api_flow_and_ownership(): void
    {
        [$user, $member] = $this->memberUser();
        // Besok, supaya tes tidak bergantung jam jalan saat ini.
        $class = GymClass::factory()->create(['day_of_week' => (int) now()->addDay()->isoFormat('E'), 'capacity' => 5]);
        $today = now()->addDay()->toDateString();

        $id = $this->actingAs($user, 'sanctum')->postJson('/api/v1/bookings', [
            'gym_class_id' => $class->id, 'booking_date' => $today,
        ])->assertCreated()->json('data.id');

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/bookings')
            ->assertOk()->assertJsonCount(1, 'data');

        [$other] = $this->memberUser();
        $this->actingAs($other, 'sanctum')->deleteJson("/api/v1/bookings/{$id}")->assertNotFound();
        $this->actingAs($user, 'sanctum')->deleteJson("/api/v1/bookings/{$id}")->assertOk();
    }

    public function test_invoice_and_check_in_history_api(): void
    {
        [$user, $member] = $this->memberUser();
        Invoice::factory()->create(['member_id' => $member->id, 'number' => 'INV-TEST-0001']);
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/check-in')->assertCreated();
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/invoices')
            ->assertOk()->assertJsonPath('data.0.number', 'INV-TEST-0001');
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/check-ins')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me')
            ->assertOk()->assertJsonPath('data.member.member_code', $member->member_code);
    }

    public function test_check_in_by_code_staff_only(): void
    {
        $this->seed(RoleSeeder::class);
        [$memberUser, $member] = $this->memberUser();
        $memberUser->assignRole('member');
        $this->actingAs($memberUser, 'sanctum')->postJson('/api/v1/check-in/kode', [
            'member_code' => $member->member_code,
        ])->assertForbidden();

        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/check-in/kode', [
            'member_code' => $member->member_code,
        ])->assertCreated()->assertJsonPath('data.member_code', $member->member_code);
    }

    public function test_classes_api_shows_seats_left(): void
    {
        GymClass::factory()->create(['capacity' => 10]);
        $this->getJson('/api/v1/classes')->assertOk()
            ->assertJsonPath('data.0.seats_left', 10);
    }
}
