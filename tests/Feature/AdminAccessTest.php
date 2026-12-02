<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.admin.email' => null]);
        $this->seed(RolesAndAdminSeeder::class);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_super_admin_can_open_dashboard_and_staff_page(): void
    {
        $admin = User::factory()->create()->assignRole(User::SUPER_ADMIN);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/shield/roles')->assertOk();
    }

    public function test_user_without_role_is_blocked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_inactive_staff_is_blocked(): void
    {
        $user = User::factory()->create(['is_active' => false])->assignRole('manager');

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_manager_cannot_manage_staff_or_roles(): void
    {
        $manager = User::factory()->create()->assignRole('manager');

        $this->actingAs($manager)->get('/admin')->assertOk();
        $this->actingAs($manager)->get('/admin/users')->assertForbidden();
        $this->actingAs($manager)->get('/admin/shield/roles')->assertForbidden();
    }

    public function test_staff_list_hides_super_admins_from_other_staff(): void
    {
        $superAdmin = User::factory()->create()->assignRole(User::SUPER_ADMIN);
        $manager = User::factory()->create()->givePermissionTo(['ViewAny:User', 'Update:User'])->assignRole('manager');

        $this->actingAs($manager)->get("/admin/users/{$superAdmin->id}/edit")->assertNotFound();
    }

    public function test_seeder_creates_super_admin_from_config(): void
    {
        config(['app.admin.email' => 'owner@example.com', 'app.admin.password' => 'secret-password-1']);

        $this->seed(RolesAndAdminSeeder::class);

        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertTrue($owner->hasRole(User::SUPER_ADMIN));
        $this->assertTrue($owner->canAccessPanel(filament()->getPanel('admin')));
    }
}
