<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Areas\Pages\CreateArea;
use App\Filament\Resources\Areas\Pages\ListAreas;
use App\Filament\Resources\CompanyProducts\Pages\ListCompanyProducts;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FilamentAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_area_role_employee_and_administrator_management(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion')
            ->assertOk()
            ->assertSeeText('Resumen del sistema');
        $this->get('/administracion/areas/crear')
            ->assertOk()
            ->assertSeeText('Nombre del área');
        $this->get('/administracion/roles/crear')
            ->assertOk()
            ->assertSeeText('Nombre del rol')
            ->assertSeeText('Paneles disponibles')
            ->assertSeeText('Permisos')
            ->assertSeeText('Ver empresas')
            ->assertSeeText('Crear valorizaciones')
            ->assertSee('desbloquear productos con un motivo registrado')
            ->assertDontSeeText('Desbloquear productos');
        $this->get('/administracion/administradores/crear')
            ->assertOk()
            ->assertSeeText('Nombres completos');
        $this->get('/administracion/empleados/crear')
            ->assertOk()
            ->assertSeeText('Datos del empleado')
            ->assertSeeText('Cuenta de acceso');
        $this->get('/administracion/productos')
            ->assertOk();
        Livewire::test(ListCompanyProducts::class)
            ->assertOk()
            ->assertActionExists('assignProducts')
            ->assertSeeText('Asignar productos')
            ->assertSee(url('/administracion/productos/asignar'), false);
        $this->get('/administracion/productos/crear')
            ->assertOk()
            ->assertSeeText('Empresa')
            ->assertSeeText('Producto o repuesto maestro')
            ->assertSeeText('Precio');
    }

    public function test_super_admin_can_edit_a_user_profile_and_username(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $user = User::factory()->create([
            'username' => 'alexjhai',
            'first_names' => 'Alex Jhair',
            'paternal_surname' => 'Vergel',
            'maternal_surname' => 'Rebaza',
        ]);
        $role = Role::query()->where('name', 'catalog_manager')->firstOrFail();
        $user->assignRole($role);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertDontSeeText('Nombre mostrado');

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->assertOk()
            ->assertSeeText('Datos personales')
            ->assertSeeText('Cuenta de acceso')
            ->assertSeeText('Roles generales')
            ->assertSeeText('Usuario')
            ->assertDontSeeText('Nombre mostrado')
            ->assertSchemaStateSet([
                'first_names' => 'Alex Jhair',
                'paternal_surname' => 'Vergel',
                'maternal_surname' => 'Rebaza',
                'username' => 'alexjhai',
                'roles' => [$role->getKey()],
            ])
            ->fillForm([
                'first_names' => 'Alex Jhair Jr.',
                'paternal_surname' => 'Vergel',
                'maternal_surname' => 'Rebaza',
                'username' => 'alexjhae',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertInstanceOf(Role::class, $user->roles()->firstOrFail());
        $this->assertSame('Administrador del catálogo', $role->display_name);
        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'first_names' => 'Alex Jhair Jr.',
            'paternal_surname' => 'Vergel',
            'maternal_surname' => 'Rebaza',
            'username' => 'alexjhae',
        ]);
    }

    public function test_employee_and_administrator_lists_only_show_their_account_types(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $administrator = User::factory()->create();
        $administrator->assignRole('catalog_manager');
        $employee = User::factory()->create(['is_approved' => false]);
        $salesRole = Role::query()->where('name', 'ventas')->firstOrFail();
        $employee->assignRole($salesRole);
        $company = Company::query()->create(['legal_name' => 'Empresa del empleado']);
        $salesRole->area->companies()->attach($company);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListUsers::class)
            ->call('loadTable')
            ->assertSee('administrator-credential', false)
            ->assertSeeText('Ver administrador')
            ->assertSeeText('Editar')
            ->assertSee(UserResource::getUrl('view', ['record' => $administrator]), false)
            ->assertCanSeeTableRecords([$admin, $administrator])
            ->assertCanNotSeeTableRecords([$employee]);

        $this->get(UserResource::getUrl('view', ['record' => $employee]))
            ->assertNotFound();

        Livewire::test(ListEmployees::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$employee])
            ->assertCanNotSeeTableRecords([$admin, $administrator])
            ->assertDontSeeText('Empresa del empleado');
    }

    public function test_super_admin_can_view_an_administrator_and_reach_its_edit_form(): void
    {
        $this->seed(AccessControlSeeder::class);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $administrator = User::factory()->create([
            'first_names' => 'Administradora',
            'paternal_surname' => 'Principal',
            'username' => 'adminpru',
        ]);
        $role = Role::query()->where('name', 'catalog_manager')->firstOrFail();
        $administrator->assignRole($role);

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel('administracion');

        $this->get(UserResource::getUrl('view', ['record' => $administrator]))
            ->assertOk()
            ->assertSeeText('Datos de la cuenta')
            ->assertSeeText('Roles y acceso')
            ->assertSeeText($administrator->email)
            ->assertSeeText($role->display_name);

        Livewire::test(ViewUser::class, ['record' => $administrator->getKey()])
            ->assertActionExists('edit')
            ->assertSeeText('Editar administrador');
    }

    public function test_old_company_membership_route_is_not_registered(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/accesos-empresas')
            ->assertNotFound();
    }

    public function test_super_admin_cannot_assign_a_username_already_in_use(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $user = User::factory()->create(['username' => 'alexjhai']);
        $user->assignRole('catalog_manager');
        User::factory()->create(['username' => 'alexjhae']);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['username' => 'alexjhae'])
            ->call('save')
            ->assertHasFormErrors(['username']);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'username' => 'alexjhai',
        ]);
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
            ->assertRedirect(AreaResource::getUrl('index'));

        $this->assertDatabaseHas('areas', [
            'nombre' => 'Operaciones',
            'descripcion' => 'Área de operaciones',
        ]);
    }

    public function test_super_admin_can_create_administrators_while_public_employee_registration_stays_closed(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $role = Role::query()->where('name', 'catalog_manager')->firstOrFail();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/administradores/crear')->assertOk();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_names' => 'Nuevo usuario',
                'paternal_surname' => 'Prueba',
                'username' => 'newuserx',
                'email' => 'newuserx@example.test',
                'password' => 'Strong-password-2026',
                'roles' => [$role->getKey()],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(UserResource::getUrl('index'));

        $createdUser = User::query()->where('username', 'newuserx')->firstOrFail();
        $this->assertTrue(Hash::check('Strong-password-2026', $createdUser->password));
        $this->assertTrue($createdUser->hasRole('catalog_manager'));

        $this->get('/registro')->assertRedirectToRoute('home');
    }

    public function test_super_admin_can_create_an_employee_with_pending_account_access(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateEmployee::class)
            ->fillForm([
                'first_names' => 'Nuevo empleado',
                'paternal_surname' => 'Prueba',
                'maternal_surname' => 'Equipo',
                'username' => 'newemplx',
                'email' => 'newemplx@example.test',
                'password' => 'Strong-password-2026',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(EmployeeResource::getUrl('index'));

        $employee = User::query()->where('username', 'newemplx')->firstOrFail();

        $this->assertFalse($employee->is_approved);
        $this->assertFalse($employee->roles()->exists());
    }

    public function test_administrator_creation_rejects_accounts_without_an_administrator_role(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'first_names' => 'Nuevo administrador',
                'paternal_surname' => 'Prueba',
                'username' => 'newadminx',
                'email' => 'newadminx@example.test',
                'password' => 'Strong-password-2026',
            ])
            ->call('create')
            ->assertHasFormErrors(['roles']);

        $this->assertDatabaseMissing('users', ['username' => 'newadminx']);
    }

    public function test_super_admin_can_activate_a_pending_user_with_area_and_role_without_company_assignment(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'is_approved' => false,
        ]);
        $company = Company::query()->create(['legal_name' => 'Empresa visible por permisos']);
        $otherCompany = Company::query()->create(['legal_name' => 'Otra empresa visible por permisos']);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $area->companies()->attach($company);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->callAction(TestAction::make('activate')->table($user), data: [
                'area_id' => $area->getKey(),
                'role_id' => $role->getKey(),
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'is_approved' => true,
        ]);
        $this->assertDatabaseMissing('company_user', [
            'user_id' => $user->getKey(),
        ]);
        $this->assertTrue($user->fresh()->hasRole('ventas'));
        $this->assertTrue($user->fresh()->hasCompanyPermission($company, 'valuations.view'));
        $this->assertFalse($user->fresh()->hasCompanyPermission($otherCompany, 'valuations.view'));
        $this->assertEqualsCanonicalizing(
            [$company->getKey()],
            $user->fresh()->accessibleCompanies(['valuations.view'])->pluck('id')->all(),
        );

        $this->actingAs($user->fresh())
            ->get('/cotizacion')
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
        $this->get('/administracion')->assertForbidden();
    }

    public function test_activation_rejects_a_role_from_a_different_area(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $user = User::factory()->create([
            'is_approved' => false,
        ]);
        $quotationArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $purchasingRole = Role::query()->where('name', 'compras')->firstOrFail();

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->callAction(TestAction::make('activate')->table($user), data: [
                'area_id' => $quotationArea->getKey(),
                'role_id' => $purchasingRole->getKey(),
            ])
            ->assertHasFormErrors(['role_id']);

        $this->assertFalse($user->fresh()->is_approved);
        $this->assertFalse($user->fresh()->hasRole('compras'));
        $this->assertDatabaseMissing('company_user', [
            'user_id' => $user->getKey(),
        ]);
    }

    public function test_activation_rejects_a_role_without_an_active_panel(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $user = User::factory()->create(['is_approved' => false]);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $role->update(['panel_ids' => []]);
        $this->assertSame([], $role->fresh()->panel_ids);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->callAction(TestAction::make('activate')->table($user), data: [
                'area_id' => $area->getKey(),
                'role_id' => $role->getKey(),
            ])
            ->assertHasFormErrors(['role_id']);

        $this->assertFalse($user->fresh()->is_approved);
        $this->assertFalse($user->fresh()->hasRole('ventas'));
    }

    public function test_super_admin_can_create_a_role_with_an_area_and_permissions(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa de cotización']);
        $area->companies()->attach($company);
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
                'panel_ids' => ['cotizacion'],
                'permissions' => $permissionIds,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $role = Role::query()->where('name', 'Cotizador')->firstOrFail();

        $this->assertSame($area->getKey(), $role->getAttribute('area_id'));
        $this->assertSame(['cotizacion'], $role->panel_ids);
        $this->assertSame(
            ['valuations.create', 'valuations.view'],
            $role->permissions()->orderBy('name')->pluck('name')->all(),
        );

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/cotizacion')
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
        $this->get('/administracion')->assertForbidden();
    }

    public function test_catalog_manager_is_limited_to_master_product_management(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');

        $this->actingAs($user);

        $this->get('/administracion')
            ->assertOk()
            ->assertSeeText('Resumen del sistema');
        $this->get('/administracion/productos-maestros')->assertOk();
        $this->get('/administracion/administradores')->assertForbidden();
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

    public function test_super_admin_can_delete_area_with_assigned_roles_and_keep_roles(): void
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

        $area->companies()->attach($company);

        $this->assertTrue($admin->can('delete', $area));
        $this->assertTrue($admin->can('delete', $role));

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListAreas::class)
            ->callAction(TestAction::make('delete')->table($area))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($area);
        $this->assertDatabaseHas('roles', [
            'id' => $role->getKey(),
            'area_id' => null,
        ]);
        $this->assertDatabaseMissing('area_company', [
            'area_id' => $area->getKey(),
            'company_id' => $company->getKey(),
        ]);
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

        Livewire::test(ListEmployees::class)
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
