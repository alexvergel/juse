<?php

namespace Tests\Feature\Filament\Resources\AreaCompanyAssignments;

use App\Filament\Resources\AreaCompanyAssignments\Pages\EditAreaCompanyAssignment;
use App\Filament\Resources\AreaCompanyAssignments\Pages\ListAreaCompanyAssignments;
use App\Models\Area;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AreaCompanyAssignmentResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_assign_companies_to_an_area(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa asignada']);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa no asignada']);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/asignacion-empresas')
            ->assertOk()
            ->assertSeeText('Asignación empresas')
            ->assertDontSeeText('Asignaciones de empresas por área');

        Livewire::test(EditAreaCompanyAssignment::class, ['record' => $area->getKey()])
            ->fillForm(['companies' => [$company->getKey()]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('area_company', [
            'area_id' => $area->getKey(),
            'company_id' => $company->getKey(),
        ]);
        $this->assertDatabaseMissing('area_company', [
            'area_id' => $area->getKey(),
            'company_id' => $otherCompany->getKey(),
        ]);

        Livewire::test(ListAreaCompanyAssignments::class)
            ->call('loadTable')
            ->assertSeeText('Empresa asignada')
            ->assertSeeText('Total empresas');
    }

    public function test_users_without_area_management_permission_cannot_open_assignments(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');

        $this->actingAs($user)
            ->get('/administracion/asignacion-empresas')
            ->assertForbidden();
    }

    public function test_company_assignment_appears_below_product_assignment_and_before_areas(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin);

        $content = $this->get('/administracion')
            ->assertOk()
            ->getContent();

        $productAssignmentPosition = strpos($content, 'Asignación productos');
        $companyAssignmentPosition = strpos($content, 'Asignación empresas');
        $areasPosition = strpos($content, 'Áreas');

        $this->assertNotFalse($productAssignmentPosition);
        $this->assertNotFalse($companyAssignmentPosition);
        $this->assertNotFalse($areasPosition);
        $this->assertLessThan($companyAssignmentPosition, $productAssignmentPosition);
        $this->assertLessThan($areasPosition, $companyAssignmentPosition);
    }
}
