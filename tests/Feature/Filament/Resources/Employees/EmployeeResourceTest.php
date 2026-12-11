<?php

namespace Tests\Feature\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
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
        $unassignedEmployee = User::factory()->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListEmployees::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$employee, $unassignedEmployee])
            ->assertSeeText('Área')
            ->assertSeeText('Cotización')
            ->assertSeeText('Sin área asignada')
            ->assertDontSeeText('Empresas');
    }
}
