<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\Pages\CreateArea;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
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
            ->assertSeeText('Permisos')
            ->assertSeeText('Ver empresas')
            ->assertSeeText('Desbloquear productos');
        $this->get('/administracion/usuarios/crear')->assertNotFound();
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

    public function test_users_are_registered_by_employees_instead_of_created_by_administrators(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/usuarios/crear')->assertNotFound();
        $this->get('/registro')->assertOk()->assertSeeText('Nombres completos');
    }

    public function test_super_admin_can_activate_a_pending_user_with_a_company_role(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'is_approved' => false,
        ]);
        $company = Company::query()->create(['legal_name' => 'Empresa habilitada']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('activate')->table($user), data: [
                'company_id' => $company->getKey(),
                'role_id' => $role->getKey(),
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'is_approved' => true,
        ]);
        $this->assertDatabaseHas('company_user', [
            'user_id' => $user->getKey(),
            'company_id' => $company->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        $this->actingAs($user->fresh())
            ->get('/cotizacion')
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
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

    public function test_access_control_seeder_preserves_custom_role_permissions_and_area(): void
    {
        $customArea = Area::query()->create([
            'nombre' => 'Área personalizada',
            'descripcion' => 'Área definida por la administración.',
        ]);
        $this->seed(AccessControlSeeder::class);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $permission = Permission::findByName('clients.manage', 'web');
        $role->syncPermissions([$permission]);
        $role->update(['area_id' => $customArea->getKey()]);
        $areaCount = Area::query()->count();

        $this->seed(AccessControlSeeder::class);
        $role->refresh();

        $this->assertSame($customArea->getKey(), $role->getAttribute('area_id'));
        $this->assertSame($areaCount, Area::query()->count());
        $this->assertSame(
            ['clients.manage'],
            $role->permissions()->orderBy('name')->pluck('name')->all(),
        );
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

    public function test_super_admin_can_soft_delete_another_admin_after_confirming_their_password(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create(['password' => 'admin-password']);
        $admin->assignRole('super_admin');
        $target = User::factory()->create(['password' => 'target-password']);
        $target->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con historial']);
        $salesRole = Role::query()->where('name', 'ventas')->firstOrFail();

        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $target->getKey(),
            'role_id' => $salesRole->getKey(),
            'is_active' => true,
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('delete')->table($target), data: [
                'confirmation_password' => 'target-password',
            ])
            ->assertHasNoFormErrors();

        $this->assertSoftDeleted($target);
        $this->assertDatabaseHas('company_user', [
            'company_id' => $company->getKey(),
            'user_id' => $target->getKey(),
        ]);
        $this->assertSame(1, User::query()->whereHas('roles', fn ($query) => $query
            ->where('name', 'super_admin')
            ->where('guard_name', 'web'))->count());
    }

    public function test_user_cannot_be_soft_deleted_with_an_incorrect_password(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $target = User::factory()->create(['password' => 'target-password']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('delete')->table($target), data: [
                'confirmation_password' => 'wrong-password',
            ])
            ->assertHasFormErrors(['confirmation_password']);

        $this->assertDatabaseHas('users', [
            'id' => $target->getKey(),
            'deleted_at' => null,
        ]);
    }

    public function test_only_super_admin_can_delete_another_user_and_cannot_delete_themselves(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole('super_admin');
        $user = User::factory()->create();

        $this->assertFalse($admin->can('delete', $admin));
        $this->assertTrue($admin->can('delete', $otherAdmin));
        $this->assertFalse($user->can('delete', $otherAdmin));
    }
}
