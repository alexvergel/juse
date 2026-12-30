<?php

namespace Tests\Feature;

use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_use_cotizacion_and_administracion_with_clients_read_only_in_cotizacion(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->actingAs($user);

        $this->get('/cotizacion')
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
        $this->get('/administracion/administradores/crear')->assertOk();
        $this->get('/administracion/empleados/crear')->assertOk();
        $this->get('/administracion/empresas/crear')->assertOk();
        $this->get('/administracion/accesos-empresas/crear')->assertNotFound();
        $this->get('/administracion/asignacion-empresas')->assertOk();
        $this->get('/administracion/areas')
            ->assertOk()
            ->assertSee(asset('images/junova-mark-light.svg'), false)
            ->assertSee(asset('images/junova-mark-dark.svg'), false)
            ->assertSee('media="(prefers-color-scheme: light)"', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false)
            ->assertSee('data-junova-mark', false)
            ->assertSee('fi-sidebar-orbit-actions', false)
            ->assertSee('href="'.route('filament.administracion.pages.configuracion').'"', false)
            ->assertSee('aria-label="Configuración"', false)
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('aria-label="Volver a JUNOVA"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSeeText('Cerrar sesión')
            ->assertSeeText('Asignación empresas')
            ->assertDontSeeText('Accesos a empresas');
        $this->get('/administracion/roles')->assertOk();
        $this->get('/administracion/areas/crear')->assertOk();
        $this->get('/administracion/roles/crear')->assertOk();
        $this->get('/cotizacion/productos/crear')->assertOk();
        $this->get('/administracion/productos-maestros/crear')->assertOk();
        $this->get('/administracion/clientes/crear')->assertOk();
        $this->get('/administracion/clientes/asignar')
            ->assertOk()
            ->assertSeeText('Asignación clientes');
        $this->get('/cotizacion/reportes')->assertOk();
        $this->get('/cotizacion/clientes')
            ->assertOk()
            ->assertSee(asset('images/junova-mark-light.svg'), false)
            ->assertSee(asset('images/junova-mark-dark.svg'), false)
            ->assertSee('media="(prefers-color-scheme: light)"', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false)
            ->assertSee('data-junova-mark', false)
            ->assertSee('fi-ta fi-loading', false)
            ->assertSeeText('Cerrar sesión')
            ->assertSeeText('Volver a JUNOVA')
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

    public function test_super_admin_can_open_marketing_with_the_shared_navigation(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get('/marketing')
            ->assertRedirect(route('filament.marketing.pages.marketing-dashboard'));

        $this->get(route('filament.marketing.pages.marketing-dashboard'))
            ->assertOk()
            ->assertSeeText('Marketing')
            ->assertSeeText('JUNOVA · Marketing')
            ->assertSeeText('Volver a JUNOVA')
            ->assertSeeText('Cerrar sesión')
            ->assertSee('data-theme-toggle', false)
            ->assertDontSee('cz-topbar-controls', false)
            ->assertDontSeeText('Nueva valorización');
    }

    public function test_super_admin_can_open_systems_with_the_shared_navigation(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->get('/sistemas')
            ->assertOk()
            ->assertSeeText('Sistemas')
            ->assertSeeText('JUNOVA · Sistemas')
            ->assertSeeText('Volver a JUNOVA')
            ->assertSeeText('Cerrar sesión')
            ->assertSee('data-theme-toggle', false)
            ->assertDontSee('cz-topbar-controls', false)
            ->assertDontSeeText('Nueva valorización');
    }

    public function test_marketing_access_does_not_grant_systems_access(): void
    {
        $this->seed(AccessControlSeeder::class);
        $role = Role::query()->create([
            'name' => 'marketing',
            'guard_name' => 'web',
            'panel_ids' => ['marketing'],
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/marketing')
            ->assertRedirect(route('filament.marketing.pages.marketing-dashboard'));

        $this->get(route('filament.marketing.pages.marketing-dashboard'))
            ->assertOk();

        $this->get('/sistemas')
            ->assertForbidden();
    }

    public function test_systems_access_does_not_grant_marketing_access(): void
    {
        $this->seed(AccessControlSeeder::class);
        $role = Role::query()->create([
            'name' => 'sistemas',
            'guard_name' => 'web',
            'panel_ids' => ['sistemas'],
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/sistemas')
            ->assertOk();

        $this->get('/marketing')
            ->assertForbidden();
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
            ->assertDontSee('max-w-[88rem]', false)
            ->assertSee('fi-ta fi-loading', false)
            ->assertSee('x-intersect.once="$wire.loadTable()"', false)
            ->assertSee('wire:loading.class.delay', false);
    }

    public function test_role_table_displays_panel_assignments_instead_of_company_assignments(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListRoles::class)
            ->call('loadTable')
            ->assertSeeText('Paneles habilitados')
            ->assertSeeText('JUNOVA · Administración')
            ->assertSeeText('JUNOVA · Cotización')
            ->assertSeeText('JUNOVA · Marketing')
            ->assertSeeText('JUNOVA · Sistemas')
            ->assertDontSeeText('Asignaciones a empresas');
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

    public static function panelNavigationPaths(): array
    {
        return [
            'cotizacion' => ['/cotizacion/clientes', 'cotizacion', true],
            'administracion' => ['/administracion/areas', 'administracion', false],
        ];
    }

    #[DataProvider('panelNavigationPaths')]
    public function test_both_panels_keep_their_navigation_and_separate_theme_shells(string $path, string $prefix, bool $topbar): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $response = $this->get($path)
            ->assertOk()
            ->assertSee('fi-width-full', false)
            ->assertSee('wire:navigate', false)
            ->assertSee('data-filament-navigation-skeleton', false)
            ->assertSee('data-panel-prefix="'.$prefix.'"', false)
            ->assertDontSee('fi-theme-switcher', false)
            ->assertDontSee('CONSULTORÍA INTEGRAL')
            ->assertDontSee('hidden w-[15rem] shrink-0 border-r', false)
            ->assertDontSee('h-16 shrink-0 items-center justify-between', false);

        if ($topbar) {
            $response
                ->assertSee('fi-body-has-topbar', false)
                ->assertDontSee('fi-sidebar-group-collapse-btn', false)
                ->assertSee('cz-topbar-controls', false)
                ->assertSee('cz-nav-back', false)
                ->assertSeeText('Volver a JUNOVA')
                ->assertSee('href="'.route('filament.cotizacion.resources.valorizaciones.create').'"', false)
                ->assertSee('aria-label="Nueva valorización"', false)
                ->assertSee('juse-brand-logo--full', false)
                ->assertSee('juse-brand-logo--compact', false);
        } else {
            $response
                ->assertDontSee('fi-body-has-topbar', false)
                ->assertSee('fi-sidebar-group-collapse-btn', false)
                ->assertDontSee('cz-topbar-controls', false)
                ->assertSee(asset('images/junova-mark-light.svg'), false)
                ->assertSee(asset('images/junova-mark-dark.svg'), false)
                ->assertDontSee('juse-brand-logo--compact', false);
        }
    }

    public function test_administration_settings_keep_quotation_options_separate_from_theme_controls(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $this->get('/administracion/configuracion')
            ->assertOk()
            ->assertDontSeeText('Apariencia')
            ->assertSeeText('Cotización')
            ->assertDontSee('fi-sidebar-theme-toggle', false);
    }

    public function test_panel_login_pages_redirect_to_the_shared_login(): void
    {
        foreach ([
            '/cotizacion/iniciar-sesion',
            '/administracion/iniciar-sesion',
            '/marketing/iniciar-sesion',
            '/sistemas/iniciar-sesion',
        ] as $path) {
            $this->get($path)
                ->assertRedirectToRoute('login');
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

        $user->assignRole($role);
        $role->area->companies()->attach($company);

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

        $user->assignRole($role);
        $role->area->companies()->attach($assignedCompany);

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

        $this->actingAs($user);

        foreach (['/cotizacion', '/administracion', '/marketing', '/sistemas'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_guest_is_redirected_from_every_workspace_panel(): void
    {
        foreach (['/cotizacion', '/administracion', '/marketing', '/sistemas'] as $path) {
            $this->get($path)->assertRedirect();
        }
    }

    public function test_catalog_area_role_can_enter_administration_but_not_cotizacion_without_company_membership(): void
    {
        $this->seed(AccessControlSeeder::class);
        $area = Area::query()->where('nombre', 'Catálogo')->firstOrFail();
        $role = Role::query()->create([
            'name' => 'catalog_reader',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
            'panel_ids' => ['administracion'],
        ]);
        $role->givePermissionTo(Permission::findByName('catalog.view', 'web'));
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user);

        $this->get('/administracion')->assertOk();
        $this->get('/cotizacion')->assertForbidden();
        $this->assertDatabaseMissing('company_user', [
            'user_id' => $user->getKey(),
        ]);
    }
}
