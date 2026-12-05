<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_use_both_panels_with_clients_read_only_in_cotizacion(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->actingAs($user);

        $this->get('/cotizacion')
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
        $this->get('/administracion/usuarios/crear')->assertNotFound();
        $this->get('/administracion/empresas/crear')->assertOk();
        $this->get('/administracion/accesos-empresas/crear')->assertOk();
        $this->get('/administracion/areas')
            ->assertOk()
            ->assertSeeText('Volver a ORBIT');
        $this->get('/administracion/roles')->assertOk();
        $this->get('/administracion/areas/crear')->assertOk();
        $this->get('/administracion/roles/crear')->assertOk();
        $this->get('/cotizacion/productos/crear')->assertOk();
        $this->get('/administracion/productos-maestros/crear')->assertOk();
        $this->get('/administracion/clientes/crear')->assertOk();
        $this->get('/cotizacion/reportes')->assertOk();
        $this->get('/cotizacion/clientes')
            ->assertOk()
            ->assertSee('fi-ta fi-loading', false)
            ->assertSeeText('Volver a ORBIT')
            ->assertDontSeeText('Inicio');
        $this->get('/cotizacion/company-clients')->assertNotFound();
        $this->get('/cotizacion/clientes/crear')->assertNotFound();
        $this->get('/cotizacion/clientes/1/editar')->assertNotFound();
        $this->get('/cotizacion/usuarios/crear')->assertNotFound();
        $this->get('/cotizacion/empresas/crear')->assertNotFound();
        $this->get('/cotizacion/accesos-empresas/crear')->assertNotFound();
        $this->get('/cotizacion/productos-maestros/crear')->assertNotFound();
        $this->get('/cotizacion/login')->assertNotFound();
        $this->get('/admin')->assertNotFound();
    }

    public function test_administration_tables_render_a_skeleton_before_loading_records(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $this->get('/administracion/areas')
            ->assertOk()
            ->assertSee('data-filament-navigation-skeleton', false)
            ->assertSee('fi-ta fi-loading', false)
            ->assertSee('x-intersect.once="$wire.loadTable()"', false)
            ->assertSee('wire:loading.class.delay', false);
    }

    public function test_commercial_reports_include_the_shared_navigation_skeleton(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $this->get('/cotizacion/reportes')
            ->assertOk()
            ->assertSee('data-filament-navigation-skeleton', false)
            ->assertSeeText('Cargando vista.')
            ->assertSee('screen === \'detail\'', false);
    }

    public function test_both_panels_keep_navigation_and_share_the_content_only_theme_shell(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        foreach ([
            '/cotizacion/clientes' => 'cotizacion',
            '/administracion/areas' => 'administracion',
        ] as $path => $panelPrefix) {
            $this->get($path)
                ->assertOk()
                ->assertSee('wire:navigate', false)
                ->assertSee('data-theme-toggle', false)
                ->assertSee('data-filament-navigation-skeleton', false)
                ->assertSee('data-panel-prefix="'.$panelPrefix.'"', false)
                ->assertDontSee('fi-topbar', false)
                ->assertDontSee('fi-theme-switcher', false)
                ->assertDontSee('fi-sidebar-group-collapse-btn', false)
                ->assertDontSee('CONSULTORÍA INTEGRAL')
                ->assertDontSee('hidden w-[15rem] shrink-0 border-r', false)
                ->assertDontSee('h-16 shrink-0 items-center justify-between', false);
        }
    }

    public function test_panel_login_pages_render_the_shared_theme_toggle(): void
    {
        foreach (['/cotizacion/iniciar-sesion', '/administracion/iniciar-sesion'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('data-theme-toggle', false)
                ->assertSeeText('CONSULTORÍA INTEGRAL');
        }
    }

    public function test_cotizacion_role_can_view_clients_but_not_create_or_edit_them(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = Company::query()->create([
            'legal_name' => 'Empresa de cotización',
        ]);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();

        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        $this->actingAs($user);

        $this->get('/cotizacion/clientes')->assertOk();
        $this->get('/cotizacion/clientes/crear')->assertNotFound();
        $this->get('/cotizacion/clientes/1/editar')->assertNotFound();
        $this->get('/administracion/clientes/crear')->assertForbidden();
    }

    public function test_a_user_can_manage_only_assigned_company_products(): void
    {
        $this->seed(AccessControlSeeder::class);
        $assignedCompany = Company::query()->create([
            'legal_name' => 'Empresa autorizada',
        ]);
        $unassignedCompany = Company::query()->create([
            'legal_name' => 'Empresa ajena',
        ]);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();

        CompanyMembership::query()->create([
            'company_id' => $assignedCompany->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        $assignedProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'ASIGNADO',
            'description' => 'Producto asignado',
        ]);
        $unassignedProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'NO-ASIGNADO',
            'description' => 'Producto no asignado',
        ]);
        $assignedCompanyProduct = CompanyProduct::query()->create([
            'company_id' => $assignedCompany->getKey(),
            'master_product_id' => $assignedProduct->getKey(),
            'price' => 100,
            'currency' => 'PEN',
        ]);
        $unassignedCompanyProduct = CompanyProduct::query()->create([
            'company_id' => $unassignedCompany->getKey(),
            'master_product_id' => $unassignedProduct->getKey(),
            'price' => 100,
            'currency' => 'PEN',
        ]);

        $this->actingAs($user);

        $this->get('/cotizacion/productos/crear')->assertOk();
        $this->get('/cotizacion/productos/'.$assignedCompanyProduct->getKey().'/editar')->assertOk();
        $this->get('/cotizacion/productos/'.$unassignedCompanyProduct->getKey().'/editar')->assertNotFound();
    }

    public function test_an_authenticated_user_without_panel_access_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/cotizacion')
            ->assertForbidden();
    }
}
