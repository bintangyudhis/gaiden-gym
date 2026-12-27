<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPackage;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiDanHalamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_packages(): void
    {
        MembershipPackage::factory()->create(['name' => 'Reguler 1 Bulan']);

        $this->get('/')->assertOk()->assertSee('Reguler 1 Bulan');
    }

    public function test_enquiry_form_stores_and_validates(): void
    {
        $this->post('/enquiry', ['name' => 'A', 'phone' => '081234567890'])
            ->assertRedirect()
            ->assertSessionHas('sukses');
        $this->assertDatabaseHas('enquiries', ['name' => 'A', 'status' => 'new']);

        $this->post('/enquiry', ['name' => ''])->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_api_packages_and_classes_are_public(): void
    {
        MembershipPackage::factory()->create();
        $this->getJson('/api/v1/packages')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/classes')->assertOk();
    }

    public function test_api_me_and_check_in_flow(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Membership::factory()->create(['member_id' => $member->id]);

        $token = $this->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.membership.status', 'active');

        $this->withToken($token)->postJson('/api/v1/check-in')->assertCreated();
        $this->withToken($token)->postJson('/api/v1/check-in')->assertStatus(422);
        $this->withToken($token)->postJson('/api/v1/check-out')->assertOk();
    }

    public function test_api_requires_auth_and_rejects_wrong_password(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();

        $user = User::factory()->create();
        $this->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertStatus(422);
    }

    public function test_admin_can_access_panel_member_cannot(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $member = User::factory()->create();
        $member->assignRole('member');

        $this->withoutVite();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($member)->get('/admin')->assertForbidden();
    }
}
