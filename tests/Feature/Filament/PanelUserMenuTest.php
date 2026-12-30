<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelUserMenuTest extends TestCase
{
    use RefreshDatabase;

    public static function nonAdministrationPanels(): array
    {
        return [
            'cotizacion' => ['/cotizacion/clientes'],
            'marketing' => ['/marketing/marketing-dashboard'],
            'sistemas' => ['/sistemas'],
        ];
    }

    public static function allPanels(): array
    {
        return ['administracion' => ['/administracion'], ...self::nonAdministrationPanels()];
    }

    #[DataProvider('allPanels')]
    public function test_panel_profile_menus_offer_theme_switch_instead_of_workspace_switch(string $path): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $this->get($path)
            ->assertOk()
            ->assertSeeInOrder(['Mi perfil', 'fi-user-menu-theme-row', 'Cerrar sesión'])
            ->assertSee('data-theme-toggle', false)
            ->assertDontSeeText('Cambiar de espacio');
    }

    #[DataProvider('nonAdministrationPanels')]
    public function test_non_administration_panels_do_not_render_topbar_appearance_or_collapse_controls(string $path): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $this->get($path)
            ->assertOk()
            ->assertDontSee('aria-label="Apariencia"', false)
            ->assertDontSee('cz-collapse-btn', false);
    }
}
