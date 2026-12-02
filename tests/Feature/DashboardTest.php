<?php

namespace Tests\Feature;

use App\Filament\Widgets\SalesChart;
use App\Filament\Widgets\SetupChecklist;
use App\Filament\Widgets\StoreStatsOverview;
use App\Filament\Widgets\WelcomeBanner;
use App\Models\User;
use Database\Seeders\RolesAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.admin.email' => null]);
        $this->seed(RolesAndAdminSeeder::class);
    }

    public function test_dashboard_widgets_render_for_super_admin(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Bilal Jamil'])->assignRole(User::SUPER_ADMIN));

        Livewire::test(WelcomeBanner::class)
            ->assertSee('Bilal Jamil')
            ->assertSee('Add staff');

        Livewire::test(StoreStatsOverview::class)
            ->assertSee('Sales today')
            ->assertSee('Rs 0');

        Livewire::test(SalesChart::class)->assertSee('Sales overview');

        Livewire::test(SetupChecklist::class)->assertSee('2 of 8 steps done');
    }

    public function test_manager_gets_no_staff_shortcuts_or_setup_checklist(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('manager'));

        Livewire::test(WelcomeBanner::class)
            ->assertDontSee('Add staff')
            ->assertDontSee('Roles &amp; access', escape: false);

        $this->assertFalse(SetupChecklist::canView());
    }

    public function test_login_page_shows_brand(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Run your whole store');
    }
}
