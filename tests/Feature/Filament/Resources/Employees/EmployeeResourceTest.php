<?php

namespace Tests\Feature\Filament\Resources\Employees;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Pages\ManageEmployeeApprovals;
use App\Filament\Resources\Employees\Pages\ViewEmployee;
use App\Models\Area;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_suspension_and_reactivation(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $employee = User::factory()->create();
        $employee->assignRole('ventas');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->callAction(TestAction::make('toggleSuspension')->table($employee))
            ->set('activeTab', 'activos')->assertCountTableRecords(0)
            ->set('activeTab', 'suspendidos')->assertCountTableRecords(1);
        $this->assertNotNull($employee->refresh()->suspended_at);

        Livewire::test(ListEmployees::class)
            ->callAction(TestAction::make('toggleSuspension')->table($employee));
        $this->assertNull($employee->refresh()->suspended_at);
    }

    public function test_super_admin_can_change_employee_roles_from_the_employee_list(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $employee = User::factory()->create();
        $employee->assignRole('ventas');
        $purchasingRole = Role::query()->where('name', 'compras')->firstOrFail();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->call('loadTable')
            ->callAction(TestAction::make('roles')->table($employee), data: [
                'roles' => [$purchasingRole->getKey()],
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(['compras'], $employee->fresh()->roles()->pluck('name')->all());
        $notification = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $admin->getKey())
            ->firstOrFail();
        $notificationData = json_decode($notification->data, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Roles de empleado actualizados', $notificationData['title']);
    }

    public function test_employee_role_change_rejects_administrator_roles(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $employee = User::factory()->create();
        $employee->assignRole('ventas');
        $administratorRole = Role::query()->where('name', 'super_admin')->firstOrFail();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->call('loadTable')
            ->mountAction(TestAction::make('roles')->table($employee))
            ->set('mountedActions.0.data.roles', [$administratorRole->getKey()])
            ->callMountedAction()
            ->assertHasFormErrors(['roles']);

        $this->assertSame(['ventas'], $employee->fresh()->roles()->pluck('name')->all());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_employee_list_shows_the_area_of_the_assigned_role(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $employee = User::factory()->create();
        $employee->assignRole('ventas');
        $company = Company::query()->create(['legal_name' => 'Empresa vinculada']);
        $salesRole = Role::query()->where('name', 'ventas')->firstOrFail();
        $salesRole->area->companies()->attach($company);
        $unassignedEmployee = User::factory()->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $this->get('/administracion')
            ->assertOk()
            ->assertDontSeeText('Aprobaciones de empleados');

        Livewire::test(ListEmployees::class)
            ->call('loadTable')
            ->assertSeeText('Aprobaciones')
            ->assertSee('employee-card', false)
            ->assertSee('employee-credential__portrait', false)
            ->assertSeeText('@'.$employee->username)
            ->assertSeeText('Ver empleado')
            ->assertSeeText('Cambiar roles')
            ->assertCanSeeTableRecords([$employee, $unassignedEmployee])
            ->assertSeeText('Área')
            ->assertSeeText('Rol')
            ->assertSeeText('Cotización')
            ->assertSeeText('Sin área asignada')
            ->assertSeeText($employee->name)
            ->assertSeeText($employee->username)
            ->assertSeeText($employee->email)
            ->assertDontSeeText('Empresa vinculada')
            ->assertDontSeeText('Sin empresas asignadas')
            ->searchTable($employee->email)
            ->assertCanSeeTableRecords([$employee])
            ->assertCanNotSeeTableRecords([$unassignedEmployee]);

        Livewire::test(ViewEmployee::class, ['record' => $employee->getKey()])
            ->assertSeeText($employee->name)
            ->assertSeeText('Roles y áreas')
            ->assertSeeText('Cambiar roles')
            ->assertSeeText('Cotización')
            ->assertSeeText('Empresa vinculada');
    }

    public function test_approval_page_lists_only_pending_employees_and_activates_the_selected_account(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $pendingEmployee = User::factory()->create(['is_approved' => false]);
        $approvedEmployee = User::factory()->create(['is_approved' => true]);
        $approvedEmployee->assignRole('ventas');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(EmployeeResource::getUrl('aprobaciones'))->assertOk();

        Livewire::test(ManageEmployeeApprovals::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$pendingEmployee])
            ->assertCanNotSeeTableRecords([$approvedEmployee])
            ->callAction(TestAction::make('activate')->table($pendingEmployee), data: [
                'area_id' => $area->getKey(),
                'role_id' => $role->getKey(),
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $pendingEmployee->getKey(),
            'is_approved' => true,
        ]);
        $this->assertTrue($pendingEmployee->fresh()->hasRole('ventas'));
        $notification = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $admin->getKey())
            ->firstOrFail();
        $notificationData = json_decode($notification->data, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Acceso de empleado aprobado', $notificationData['title']);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $pendingEmployee->getKey(),
        ]);

    }
}
