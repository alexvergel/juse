<?php

namespace Tests\Feature\Filament\Resources\Employees;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Pages\ManageEmployeeApprovals;
use App\Models\Area;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_list_shows_the_area_of_the_assigned_role(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $employee = User::factory()->create();
        $employee->assignRole('ventas');
        $company = Company::query()->create(['legal_name' => 'Empresa vinculada']);
        $employee->companyMemberships()->create([
            'company_id' => $company->getKey(),
            'role_id' => Role::query()->where('name', 'admin_empresa')->valueOrFail('id'),
        ]);
        $unassignedEmployee = User::factory()->create();
        $inactiveCompany = Company::query()->create(['legal_name' => 'Empresa sin acceso activo']);
        $unassignedEmployee->companyMemberships()->create([
            'company_id' => $inactiveCompany->getKey(),
            'role_id' => Role::query()->where('name', 'admin_empresa')->valueOrFail('id'),
            'is_active' => false,
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$employee, $unassignedEmployee])
            ->assertSeeText('Área')
            ->assertSeeText('Cotización')
            ->assertSeeText('Sin área asignada')
            ->assertSeeText('Empresas vinculadas')
            ->assertSeeText('Empresa vinculada')
            ->assertDontSeeText('Empresa sin acceso activo')
            ->assertSeeText('Sin empresa asignada');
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
    }
}
