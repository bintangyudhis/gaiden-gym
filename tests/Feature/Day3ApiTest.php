<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day3ApiTest extends TestCase
{
    use RefreshDatabase;

    private function memberUser(): array
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Membership::factory()->create(['member_id' => $member->id]);

        return [$user, $member];
    }

    public function test_coupon_check_api(): void
    {
        [$user] = $this->memberUser();
        $package = MembershipPackage::factory()->create(['price' => 250000]);
        Coupon::factory()->create(['code' => 'HEMAT20', 'discount_percent' => 20]);

        $this->postJson('/api/v1/coupons/check', [
            'code' => 'HEMAT20', 'membership_package_id' => $package->id,
        ])->assertUnauthorized();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/coupons/check', [
            'code' => 'hemat20', 'membership_package_id' => $package->id,
        ])->assertOk()
            ->assertJsonPath('data.discounted_price', 200000)
            ->assertJsonPath('data.discount_percent', 20);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/coupons/check', [
            'code' => 'NGACO', 'membership_package_id' => $package->id,
        ])->assertUnprocessable();
    }

    public function test_booking_waitlist_api(): void
    {
        [$firstUser] = $this->memberUser();
        [$secondUser] = $this->memberUser();
        $class = GymClass::factory()->create([
            'day_of_week' => (int) now()->addDay()->isoFormat('E'), 'capacity' => 1,
        ]);
        $today = now()->addDay()->toDateString();

        $this->actingAs($firstUser, 'sanctum')->postJson('/api/v1/bookings', [
            'gym_class_id' => $class->id, 'booking_date' => $today,
        ])->assertCreated()->assertJsonPath('data.status', 'booked');

        $this->actingAs($secondUser, 'sanctum')->postJson('/api/v1/bookings', [
            'gym_class_id' => $class->id, 'booking_date' => $today,
        ])->assertUnprocessable();

        $this->actingAs($secondUser, 'sanctum')->postJson('/api/v1/bookings', [
            'gym_class_id' => $class->id, 'booking_date' => $today, 'waitlist' => true,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'waitlisted')
            ->assertJsonPath('data.waitlist_position', 1);
    }

    public function test_report_and_export_commands(): void
    {
        $this->artisan('gym:laporan')->assertSuccessful();
        $this->artisan('gym:laporan', ['--bulan' => 'desember'])->assertFailed();

        $file = tempnam(sys_get_temp_dir(), 'invoice').'.csv';
        $this->artisan('gym:ekspor-invoice', ['--file' => $file])->assertSuccessful();
        $this->assertStringContainsString('nomor,member,kode_member', (string) file_get_contents($file));
        @unlink($file);
    }
}
