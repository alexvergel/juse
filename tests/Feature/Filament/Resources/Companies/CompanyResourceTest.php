<?php

namespace Tests\Feature\Filament\Resources\Companies;

use App\Filament\Resources\Companies\CompanyResource;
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
