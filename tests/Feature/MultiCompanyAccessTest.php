<?php

namespace Tests\Feature;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MultiCompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_users_can_access_companies_assigned_to_their_area_role(): void
    {
        $user = User::factory()->create();
        $company = Company::query()->create(['legal_name' => 'Empresa A']);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa B']);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->create([
            'name' => 'ventas_area_scope',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $role->givePermissionTo(
            Permission::query()->create(['name' => 'companies.view', 'guard_name' => 'web']),
        );
        $area->companies()->attach($company);
        $user->assignRole($role);

        $this->assertTrue($user->hasCompanyAccess($company));
        $this->assertFalse($user->hasCompanyAccess($otherCompany));
        $this->assertTrue($user->can('view', $company));
        $this->assertTrue($user->can('view', $otherCompany));

        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        $visibleCompanyIds = CompanyResource::getEloquentQuery()->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$company->id, $otherCompany->id], $visibleCompanyIds);

        $area->companies()->detach($company);

        $this->assertFalse($user->hasCompanyAccess($company));
        $this->assertEqualsCanonicalizing(
            [$company->id, $otherCompany->id],
            CompanyResource::getEloquentQuery()->pluck('id')->all(),
        );
    }

    public function test_company_permissions_come_from_the_role_assigned_to_the_users_area(): void
    {
        $user = User::factory()->create();
        $company = Company::query()->create(['legal_name' => 'Empresa A']);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa B']);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->create([
            'name' => 'admin_empresa_area_scope',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $permission = Permission::query()->create(['name' => 'companies.update', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $area->companies()->attach($company);
        $user->assignRole($role);

        $this->assertTrue($user->hasCompanyPermission($company, 'companies.update'));
        $this->assertFalse($user->hasCompanyPermission($otherCompany, 'companies.update'));
        $this->assertTrue($user->can('update', $company));
        $this->assertFalse($user->can('update', $otherCompany));
    }

    public function test_global_role_permissions_are_limited_to_companies_assigned_to_the_role_area(): void
    {
        $user = User::factory()->create();
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $otherArea = Area::query()->where('nombre', 'Compras')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa de ventas']);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa de compras']);
        $role = Role::query()->create([
            'name' => 'ventas_area_scope',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $role->givePermissionTo(
            Permission::query()->create(['name' => 'company_catalog.view', 'guard_name' => 'web']),
        );
        $area->companies()->attach($company);
        $otherArea->companies()->attach($otherCompany);
        $user->assignRole($role);

        $this->assertTrue($user->hasCompanyPermission($company, 'company_catalog.view'));
        $this->assertFalse($user->hasCompanyPermission($otherCompany, 'company_catalog.view'));
        $this->assertEqualsCanonicalizing(
            [$company->getKey()],
            $user->accessibleCompanies(['company_catalog.view'])->pluck('id')->all(),
        );
        $this->assertTrue($user->hasAnyCompanyPermission('company_catalog.view'));
    }

    public function test_global_role_has_no_company_access_until_its_area_is_assigned_a_company(): void
    {
        $user = User::factory()->create();
        $area = Area::query()->where('nombre', 'Logística')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa sin asignación al área']);
        $role = Role::query()->create([
            'name' => 'logistica_area_scope',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $role->givePermissionTo(
            Permission::query()->create(['name' => 'clients.view', 'guard_name' => 'web']),
        );
        $user->assignRole($role);

        $this->assertFalse($user->hasCompanyPermission($company, 'clients.view'));
        $this->assertFalse($user->hasAnyCompanyPermission('clients.view'));
        $this->assertSame([], $user->accessibleCompanies(['clients.view'])->pluck('id')->all());
    }

    public function test_each_company_sees_only_its_own_catalog_selection_and_price(): void
    {
        $company = Company::query()->create(['legal_name' => 'Empresa A']);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa B']);
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'TEST-001',
            'unit_of_measure' => 'UND',
            'description' => 'Producto de prueba',
            'unit_weight' => 1.25,
        ]);

        CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $product->id,
            'price' => '120.5000',
            'currency' => 'PEN',
        ]);

        $this->assertSame(1, $company->catalogProducts()->count());
        $this->assertSame(0, $otherCompany->catalogProducts()->count());
        $this->assertSame('120.5000', $company->catalogProducts()->first()->price);
    }

    public function test_changes_to_company_records_are_audited(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $company = Company::query()->create(['legal_name' => 'Empresa inicial']);
        $company->update(['legal_name' => 'Empresa actualizada']);

        $activity = Activity::query()
            ->where('subject_type', Company::class)
            ->where('subject_id', $company->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($user->id, $activity->causer_id);
        $this->assertSame('Empresa actualizada', $activity->properties['attributes']['legal_name']);
        $this->assertSame('Empresa inicial', $activity->properties['old']['legal_name']);
    }

    public function test_deactivated_companies_are_not_accessible_even_with_a_membership(): void
    {
        $user = User::factory()->create();
        $company = Company::query()->create([
            'legal_name' => 'Empresa inactiva',
            'is_active' => false,
        ]);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->create([
            'name' => 'ventas_area_scope',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $role->givePermissionTo(
            Permission::query()->create(['name' => 'companies.view', 'guard_name' => 'web']),
        );
        $area->companies()->attach($company);
        $user->assignRole($role);

        $this->assertFalse($user->hasCompanyAccess($company));
    }

    public function test_company_catalog_permissions_do_not_cross_company_boundaries(): void
    {
        $user = User::factory()->create();
        $company = Company::query()->create(['legal_name' => 'Empresa A']);
        $otherCompany = Company::query()->create(['legal_name' => 'Empresa B']);
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'TEST-002',
            'description' => 'Producto de otra empresa',
        ]);
        $companyProduct = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $product->id,
            'price' => '25.0000',
            'currency' => 'PEN',
        ]);
        CompanyProduct::query()->create([
            'company_id' => $otherCompany->id,
            'master_product_id' => $product->id,
            'price' => '99.0000',
            'currency' => 'USD',
        ]);

        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->create([
            'name' => 'catalog_admin_area_scope',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $role->givePermissionTo(
            Permission::query()->create(['name' => 'company_catalog.view', 'guard_name' => 'web']),
            Permission::query()->create(['name' => 'company_catalog.manage', 'guard_name' => 'web']),
        );
        $area->companies()->attach($company);
        $user->assignRole($role);

        $this->assertTrue($user->can('view', $companyProduct));
        $this->assertTrue($user->can('update', $companyProduct));
        $this->assertFalse($user->hasCompanyAccess($otherCompany));

        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        $visibleCatalogIds = CompanyProductResource::getEloquentQuery()->pluck('id')->all();
        $this->assertSame([$companyProduct->id], $visibleCatalogIds);
    }

    public function test_only_super_admin_can_manage_area_company_assignments(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->can('create', Area::class));

        $role = Role::query()->create(['name' => 'super_admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        $this->assertTrue($user->can('create', Area::class));
    }

    public function test_user_audit_never_records_password_values(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update([
            'first_names' => 'Updated',
            'paternal_surname' => 'Name',
            'password' => 'changed-password',
        ]);

        $activity = Activity::query()
            ->where('subject_type', User::class)
            ->where('subject_id', $user->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Updated', $activity->properties['attributes']['first_names']);
        $this->assertArrayNotHasKey('password', $activity->properties['attributes']);
        $this->assertArrayNotHasKey('password', $activity->properties['old']);
    }

    public function test_legacy_company_membership_does_not_grant_area_management_access(): void
    {
        $user = User::factory()->create();
        $company = Company::query()->create(['legal_name' => 'Empresa A']);
        $role = Role::query()->create(['name' => 'admin_empresa', 'guard_name' => 'web']);
        $role->givePermissionTo(
            Permission::query()->create(['name' => 'companies.users.manage', 'guard_name' => 'web']),
        );

        CompanyMembership::query()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);

        $this->assertFalse($user->can('create', Area::class));
        $this->assertFalse($user->hasCompanyPermission($company, 'companies.users.manage'));
    }

    public function test_only_super_admin_can_manage_users_and_global_roles(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->can('viewAny', User::class));

        $role = Role::query()->create(['name' => 'super_admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        $this->assertTrue($user->can('viewAny', User::class));
    }
}
