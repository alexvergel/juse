<?php

namespace Tests\Feature\Filament\Resources\Companies;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_company_registration_and_edit_existing_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa inicial']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->assertOk()
            ->assertActionExists('create');

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertOk()
            ->fillForm([
                'legal_name' => 'Empresa actualizada',
                'tax_id' => '20123456789',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CompanyResource::getUrl('index'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->getKey(),
            'legal_name' => 'Empresa actualizada',
            'tax_id' => '20123456789',
        ]);
    }

    public function test_approved_staff_can_view_all_companies_without_gaining_write_access(): void
    {
        $this->seed(AccessControlSeeder::class);
        $manager = User::factory()->create();
        $manager->assignRole('catalog_manager');
        $companies = [
            Company::query()->create(['legal_name' => 'Empresa asignada']),
            Company::query()->create(['legal_name' => 'Empresa sin asignación']),
        ];
        $this->actingAs($manager);
        Filament::setCurrentPanel('administracion');

        $this->assertTrue($manager->can('viewAny', Company::class));
        $this->assertTrue($manager->can('view', $companies[1]));
        $this->assertFalse($manager->can('update', $companies[1]));

        Livewire::test(ListCompanies::class)
            ->assertOk()
            ->call('loadTable')
            ->assertCanSeeTableRecords($companies);

        $this->get(CompanyResource::getUrl('view', ['record' => $companies[1]]))
            ->assertOk()
            ->assertSee('Empresa sin asignación');

        $this->get('/administracion/empresas/'.$companies[1]->getKey().'/editar')
            ->assertForbidden();
    }

    public function test_super_admin_can_delete_a_company_without_related_records(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa sin actividad']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->callAction(TestAction::make('delete')->table($company))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($company);
    }

    public function test_company_id_is_generated_from_name_and_cannot_be_overridden(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateCompany::class)
            ->fillForm([
                'legal_name' => 'SERVICIOS Y NEGOCIOS DEL NORTE (I.R.L., S.A.C.)',
                'company_code' => 'ID-MANUAL',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $company = Company::query()
            ->where('legal_name', 'SERVICIOS Y NEGOCIOS DEL NORTE (I.R.L., S.A.C.)')
            ->firstOrFail();
        $secondCompany = Company::query()->create([
            'legal_name' => 'SERVICIOS DEL NORTE NACIONAL S.A.C.',
        ]);

        $this->assertSame('SNN', $company->getAttribute('company_code'));
        $this->assertSame('SNN2', $secondCompany->getAttribute('company_code'));

        $company->update([
            'legal_name' => 'COMERCIAL Y DESARROLLO DEL NORTE',
        ]);

        $this->assertSame('CDN', $company->fresh()->getAttribute('company_code'));
    }

    public function test_company_table_opens_a_full_detail_view_from_its_short_summary(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create([
            'legal_name' => 'Empresa de ejemplo S.A.C.',
            'tax_id' => '20123456789',
            'fiscal_address' => 'Domicilio fiscal completo',
            'local_address' => 'Dirección del local alquilado',
            'email' => 'contacto@ejemplo.com',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$company])
            ->assertDontSee('contacto@ejemplo.com')
            ->assertActionExists(TestAction::make('view')->table($company))
            ->assertTableActionHasUrl(
                'view',
                CompanyResource::getUrl('view', ['record' => $company]),
                $company,
            );

        $this->get(CompanyResource::getUrl('view', ['record' => $company]))
            ->assertOk()
            ->assertSee('Domicilio fiscal completo')
            ->assertSee('Dirección del local alquilado')
            ->assertSee('contacto@ejemplo.com');
    }

    public function test_super_admin_cannot_delete_a_company_with_memberships(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa asignada']);
        $member = User::factory()->create();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $member->getKey(),
            'role_id' => $role->getKey(),
        ]);

        $this->assertFalse($admin->can('delete', $company));
    }
}
