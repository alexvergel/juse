<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'companies.view',
            'companies.create',
            'companies.update',
            'companies.users.manage',
            'catalog.view',
            'catalog.manage',
            'company_catalog.view',
            'company_catalog.manage',
            'clients.view',
            'clients.manage',
            'valuations.view',
            'valuations.create',
            'valuations.unlock',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $allPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->get();

        $superAdmin = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]);
        $superAdmin->syncPermissions($allPermissions);

        $catalogManager = Role::firstOrCreate([
            'name' => 'catalog_manager',
            'guard_name' => 'web',
        ]);
        $catalogManager->syncPermissions([
            'catalog.view',
            'catalog.manage',
        ]);

        $companyAdmin = Role::firstOrCreate([
            'name' => 'admin_empresa',
            'guard_name' => 'web',
        ]);
        $companyAdmin->syncPermissions([
            'companies.view',
            'companies.update',
            'companies.users.manage',
            'catalog.view',
            'company_catalog.view',
            'company_catalog.manage',
            'clients.view',
            'clients.manage',
            'valuations.view',
            'valuations.create',
            'valuations.unlock',
        ]);

        $rolePermissions = [
            'ventas' => [
                'companies.view',
                'catalog.view',
                'company_catalog.view',
                'clients.view',
                'clients.manage',
                'valuations.view',
                'valuations.create',
            ],
            'compras' => [
                'companies.view',
                'catalog.view',
                'catalog.manage',
                'company_catalog.view',
                'company_catalog.manage',
            ],
            'logistica' => [
                'companies.view',
                'catalog.view',
                'company_catalog.view',
            ],
            'contador' => [
                'companies.view',
                'catalog.view',
                'company_catalog.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $rolePermissionNames) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($rolePermissionNames);
        }

        $readOnly = Role::firstOrCreate([
            'name' => 'solo_lectura',
            'guard_name' => 'web',
        ]);
        $readOnly->syncPermissions([
            'companies.view',
            'catalog.view',
            'company_catalog.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
