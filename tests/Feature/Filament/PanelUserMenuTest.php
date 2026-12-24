<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelUserMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_profile_menus_offer_theme_switch_instead_of_workspace_switch(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        foreach (['/administracion', '/cotizacion/clientes', '/marketing', '/sistemas'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSeeInOrder(['Mi perfil', 'fi-user-menu-theme-row', 'Cerrar sesión'])
                ->assertSee('data-theme-toggle', false)
                ->assertDontSeeText('Cambiar de espacio');
        }
    }

    public function test_non_administration_panels_do_not_render_topbar_appearance_or_collapse_controls(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        foreach (['/cotizacion/clientes', '/marketing', '/sistemas'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('aria-label="Apariencia"', false)
                ->assertDontSee('cz-collapse-btn', false);
        }
    }
}
