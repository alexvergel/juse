<?php

namespace Tests\Feature\Filament;

use App\Models\Company;
use App\Models\MasterProduct;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_ordered_navigation_and_dashboard_metrics_without_recent_activity(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin);
        Company::query()->create(['legal_name' => 'Empresa del dashboard']);
        MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'PROD-01',
            'description' => 'Producto del dashboard',
        ]);
        MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'REP-01',
            'description' => 'Repuesto del dashboard',
        ]);

        $this->get('/administracion')
            ->assertOk()
            ->assertSee('fi-page-heading-icon', false)
            ->assertSee('fi-page-heading-subheading', false)
            ->assertSeeText('Resumen del sistema')
            ->assertSeeText('Análisis gráfico')
            ->assertSee('data-administration-dashboard-chart', false)
            ->assertSeeText('Productos: 1 registro')
            ->assertDontSeeText('Actividad comercial')
            ->assertSeeText('Valorizaciones del mes')
            ->assertSeeText('Cotizaciones del mes')
            ->assertSeeTextInOrder([
                'Dashboard',
                'Empresas',
                'Clientes',
                'Productos',
                'Asignación productos',
                'Asignación empresas',
                'Asignación clientes',
                'Empleados',
                'Áreas',
                'Roles',
                'Administradores',
            ])
            ->assertSee('fi-sidebar-orbit-actions', false)
            ->assertSee('href="'.route('filament.administracion.pages.configuracion').'"', false)
            ->assertSee('aria-label="Configuración"', false)
            ->assertSee('aria-label="Volver a JUNOVA"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSeeText('Cerrar sesión')
            ->assertSeeText('1')
            ->assertSeeText('Empresas')
            ->assertSeeText('Empleados')
            ->assertSeeText('Administradores')
            ->assertSeeText('Áreas')
            ->assertSeeText('Solicitudes pendientes')
            ->assertSeeText('Clientes')
            ->assertSeeText('Repuestos')
            ->assertSeeText('Asignaciones')
            ->assertDontSeeText('Accesos a empresas')
            ->assertDontSeeText('Cambios recientes')
            ->assertDontSeeText('Actualizado');
    }

    public function test_recent_activity_is_shown_in_configuration_instead_of_dashboard(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'PROD-02',
            'description' => 'Producto para cambios recientes',
        ]);

        $this->get('/administracion')
            ->assertOk()
            ->assertDontSeeText('Cambios recientes');

        $this->get('/administracion/configuracion')
            ->assertOk()
            ->assertSeeText('Cambios recientes')
            ->assertSeeText('creó un producto o repuesto')
            ->assertSeeText('por '.$admin->name);
    }

    public function test_catalog_manager_only_sees_metrics_for_accessible_modules(): void
    {
        $this->seed(AccessControlSeeder::class);
        $manager = User::factory()->create();
        $manager->assignRole('catalog_manager');
        Company::query()->create(['legal_name' => 'Empresa visible']);

        $this->actingAs($manager);

        $this->get('/administracion')
            ->assertOk()
            ->assertSeeText('Productos')
            ->assertSeeText('Empresas')
            ->assertDontSeeText('Áreas')
            ->assertDontSeeText('Roles')
            ->assertDontSeeText('Usuarios')
            ->assertDontSee('href="'.route('filament.administracion.pages.configuracion').'"', false)
            ->assertDontSeeText('Cambios recientes');
    }
}
