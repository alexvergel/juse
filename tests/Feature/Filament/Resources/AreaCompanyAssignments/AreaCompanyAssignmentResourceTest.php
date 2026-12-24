<?php

namespace Tests\Feature\Filament\Resources\AreaCompanyAssignments;

use App\Filament\Resources\AreaCompanyAssignments\Pages\AssignAreaCompanies;
use App\Filament\Resources\AreaCompanyAssignments\Pages\EditAreaCompanyAssignment;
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
        $company = Company::query()->create([
            'legal_name' => 'Empresa asignada',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AV. NO MOSTRAR',
        ]);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa no asignada']);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/asignacion-empresas')
            ->assertOk()
            ->assertSeeText('Asignación empresas')
            ->assertSeeText('RUC 20123456789')
            ->assertDontSeeText('AV. NO MOSTRAR')
            ->assertDontSeeText('Asignaciones de empresas por área');

        Livewire::test(AssignAreaCompanies::class)
            ->set('areaId', (string) $area->getKey())
            ->set('selectedCompanyIds', [(string) $company->getKey()])
            ->call('confirmAssignment')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('area_company', [
            'area_id' => $area->getKey(),
            'company_id' => $company->getKey(),
        ]);
        $this->assertDatabaseMissing('area_company', [
            'area_id' => $area->getKey(),
            'company_id' => $otherCompany->getKey(),
        ]);
        $this->assertDatabaseCount('notifications', 1);

        Livewire::test(AssignAreaCompanies::class)
            ->set('areaId', (string) $area->getKey())
            ->assertSeeText('empresa asignada')
            ->call('switchList', true)
            ->set('removeIds', [$company->id, $otherCompany->id])
            ->call('applyChanges')
            ->assertHasErrors('removeIds');

        $this->assertTrue($area->companies()->whereKey($company)->exists());

        Livewire::test(AssignAreaCompanies::class)
            ->set('areaId', (string) $area->id)
            ->call('switchList', true)
            ->set('removeIds', [$company->id])
            ->call('applyChanges')
            ->assertHasNoErrors();

        $this->assertFalse($area->companies()->whereKey($company)->exists());
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_super_admin_can_apply_company_assignments_and_notify_administrators(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa agregada']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignAreaCompanies::class)
            ->set('areaId', (string) $area->getKey())
            ->set('selectedCompanyIds', [(string) $company->getKey()])
            ->call('applyChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('area_company', [
            'area_id' => $area->getKey(),
            'company_id' => $company->getKey(),
        ]);
        $this->assertDatabaseCount('notifications', 1);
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

    public function test_editing_area_company_relationships_notifies_super_admins(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa editada']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditAreaCompanyAssignment::class, ['record' => $area->getKey()])
            ->fillForm(['companies' => [$company->getKey()]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($area->companies()->whereKey($company)->exists());
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->getKey(),
        ]);
    }

    public function test_switching_areas_resets_search_and_shows_companies_from_other_areas(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $firstArea = Area::query()->where('nombre', 'Administración')->firstOrFail();
        $secondArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $company = Company::query()->create([
            'legal_name' => 'Empresa compartida',
            'tax_id' => '20123456789',
        ]);
        $company->areas()->attach($firstArea->getKey());

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignAreaCompanies::class)
            ->set('areaId', (string) $firstArea->getKey())
            ->assertDontSeeText('Empresa compartida')
            ->set('search', 'SIN COINCIDENCIA')
            ->set('areaId', (string) $secondArea->getKey())
            ->assertSeeText('Empresa compartida');
    }

    public function test_assignments_follow_areas_and_start_with_companies(): void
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
        $this->assertLessThan($productAssignmentPosition, $companyAssignmentPosition);
        $this->assertLessThan($companyAssignmentPosition, $areasPosition);
    }
}
