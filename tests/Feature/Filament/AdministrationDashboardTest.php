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

    public function test_super_admin_sees_ordered_navigation_dashboard_metrics_and_recent_activity(): void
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
            ->assertSeeText('Resumen del sistema')
            ->assertSeeTextInOrder([
                'Dashboard',
                'Empresas',
                'Clientes',
                'Productos',
                'Asignacion productos',
                'Áreas',
                'Roles',
                'Usuarios',
                'Configuración',
            ])
            ->assertSeeText('1')
            ->assertSeeText('Empresas')
            ->assertSeeText('Repuestos')
            ->assertSeeText('Cambios recientes')
            ->assertSeeText('creó un producto o repuesto')
            ->assertSeeText('por '.$admin->name)
            ->assertDontSeeText('Accesos a empresas');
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
            ->assertSeeText('Cambios recientes');
    }
}
