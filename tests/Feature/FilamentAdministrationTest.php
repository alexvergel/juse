<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\Pages\CreateArea;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FilamentAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_area_role_and_user_management(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->actingAs($user);

        $this->get('/administracion')
            ->assertRedirectToRoute('filament.administracion.resources.areas.index');
        $this->get('/administracion/areas/crear')
            ->assertOk()
            ->assertSeeText('Nombre del área');
        $this->get('/administracion/roles/crear')
            ->assertOk()
            ->assertSeeText('Nombre del rol')
            ->assertSeeText('Permisos');
        $this->get('/administracion/usuarios/crear')->assertOk();
    }

    public function test_super_admin_can_create_an_area_from_its_form(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateArea::class)
            ->fillForm([
                'nombre' => 'Operaciones',
                'descripcion' => 'Área de operaciones',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('areas', [
            'nombre' => 'Operaciones',
            'descripcion' => 'Área de operaciones',
        ]);
    }

    public function test_super_admin_can_create_a_user_from_the_administration_panel(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Nuevo trabajador',
                'email' => 'nuevo.trabajador@example.test',
                'password' => 'temporary-password',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'name' => 'Nuevo trabajador',
            'email' => 'nuevo.trabajador@example.test',
        ]);
    }

    public function test_super_admin_can_create_a_role_with_an_area_and_permissions(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $permissionIds = Permission::query()
            ->whereIn('name', ['valuations.view', 'valuations.create'])
            ->orderBy('name')
            ->pluck('id')
            ->all();
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'Cotizador',
                'area_id' => $area->getKey(),
                'permissions' => $permissionIds,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $role = Role::query()->where('name', 'Cotizador')->firstOrFail();

        $this->assertSame($area->getKey(), $role->getAttribute('area_id'));
        $this->assertSame(
            ['valuations.create', 'valuations.view'],
            $role->permissions()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_catalog_manager_is_limited_to_master_product_management(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');

        $this->actingAs($user);

        $this->get('/administracion')
            ->assertRedirectToRoute('filament.administracion.resources.productos-maestros.index');
        $this->get('/administracion/productos-maestros')->assertOk();
        $this->get('/administracion/usuarios')->assertForbidden();
        $this->get('/administracion/areas')->assertForbidden();
        $this->get('/administracion/roles')->assertForbidden();
        $this->get('/cotizacion')->assertForbidden();
    }

    public function test_cotizacion_role_is_assigned_to_its_area_and_cannot_manage_clients(): void
    {
        $this->seed(AccessControlSeeder::class);

        $cotizacionArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $salesRole = Role::query()->where('name', 'ventas')->firstOrFail();

        $this->assertSame($cotizacionArea->getKey(), $salesRole->getAttribute('area_id'));
        $this->assertSame(true, $salesRole->hasPermissionTo('company_catalog.manage'));
        $this->assertSame(false, $salesRole->hasPermissionTo('clients.manage'));
    }

    public function test_area_and_role_cannot_be_deleted_while_assigned(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $area = Area::query()->create([
            'nombre' => 'Operaciones',
            'descripcion' => 'Área de operaciones',
        ]);
        $role = Role::query()->create([
            'name' => 'Coordinador',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $company = Company::query()->create([
            'legal_name' => 'Empresa asignada',
        ]);

        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        $this->assertSame(false, $admin->can('delete', $area));
        $this->assertSame(false, $admin->can('delete', $role));
    }
}
