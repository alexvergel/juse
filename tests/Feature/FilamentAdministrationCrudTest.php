<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\Pages\ListAreas;
use App\Filament\Resources\CompanyClients\Pages\ListCompanyClients;
use App\Filament\Resources\CompanyMemberships\Pages\ListCompanyMemberships;
use App\Filament\Resources\CompanyProducts\Pages\ListCompanyProducts;
use App\Filament\Resources\MasterProducts\Pages\ListMasterProducts;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FilamentAdministrationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_edit_the_system_role_but_cannot_delete_it(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $systemRole = Role::query()->where('name', 'super_admin')->firstOrFail();
        $generalArea = Area::query()->where('nombre', 'General')->firstOrFail();
        $permission = Permission::findByName('clients.manage', 'web');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditRole::class, ['record' => $systemRole->getKey()])
            ->fillForm([
                'display_name' => 'Administrador de pruebas',
                'area_id' => $generalArea->getKey(),
                'permissions' => [$permission->getKey()],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $systemRole->refresh();
        $this->assertSame('super_admin', $systemRole->name);
        $this->assertSame('Administrador de pruebas', $systemRole->display_name);
        $this->assertSame($generalArea->getKey(), $systemRole->area_id);
        $this->assertSame(
            ['clients.manage'],
            $systemRole->permissions()->orderBy('name')->pluck('name')->all(),
        );
        $this->assertTrue($admin->fresh()->hasRole('super_admin'));
        $this->assertFalse($admin->fresh()->can('delete', $systemRole));
    }

    public function test_super_admin_can_delete_unused_areas_roles_and_master_products(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $area = Area::query()->create([
            'nombre' => 'Área temporal',
            'descripcion' => 'Área para verificar eliminación.',
        ]);
        $role = Role::query()->create([
            'name' => 'rol_temporal',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'TEMP-001',
            'description' => 'Producto temporal',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListRoles::class)
            ->callAction(TestAction::make('delete')->table($role))
            ->assertHasNoFormErrors();
        Livewire::test(ListAreas::class)
            ->callAction(TestAction::make('delete')->table($area))
            ->assertHasNoFormErrors();
        Livewire::test(ListMasterProducts::class)
            ->callAction(TestAction::make('delete')->table($product))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($role);
        $this->assertModelMissing($area);
        $this->assertModelMissing($product);
    }

    public function test_super_admin_can_delete_unused_company_products_and_clients(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa temporal']);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'TEMP-002',
            'description' => 'Producto asignado temporal',
        ]);
        $companyProduct = CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $masterProduct->getKey(),
            'price' => 10,
            'currency' => 'PEN',
        ]);
        $masterClient = MasterClient::query()->create([
            'legal_name' => 'Cliente temporal',
        ]);
        $companyClient = CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanyProducts::class)
            ->callAction(TestAction::make('delete')->table($companyProduct))
            ->assertHasNoFormErrors();
        Livewire::test(ListCompanyClients::class)
            ->callAction(TestAction::make('delete')->table($companyClient))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($companyProduct);
        $this->assertModelMissing($companyClient);
    }

    public function test_super_admin_can_delete_a_company_membership_from_its_list(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $member = User::factory()->create();
        $company = Company::query()->create(['legal_name' => 'Empresa temporal']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $membership = CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $member->getKey(),
            'role_id' => $role->getKey(),
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanyMemberships::class)
            ->callAction(TestAction::make('delete')->table($membership))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($membership);
    }
}
