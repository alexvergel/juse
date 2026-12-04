<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $areas = [
            'Administración' => 'Administración general del sistema y la empresa.',
            'Cotización' => 'Valorización, cotizaciones y gestión de productos asignados.',
            'Catálogo' => 'Administración del catálogo maestro de productos y repuestos.',
            'Compras' => 'Funciones del área de compras.',
            'Logística' => 'Funciones del área de logística.',
            'Contabilidad' => 'Funciones del área de contabilidad.',
            'General' => 'Roles sin un área específica.',
        ];

        foreach ($areas as $name => $description) {
            Area::query()->firstOrCreate(
                ['nombre' => $name],
                ['descripcion' => $description],
            );
        }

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
                'company_catalog.manage',
                'clients.view',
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

        $roleAreas = [
            'super_admin' => 'Administración',
            'admin_empresa' => 'Administración',
            'catalog_manager' => 'Catálogo',
            'ventas' => 'Cotización',
            'compras' => 'Compras',
            'logistica' => 'Logística',
            'contador' => 'Contabilidad',
            'solo_lectura' => 'General',
        ];

        foreach ($roleAreas as $roleName => $areaName) {
            Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->update([
                    'area_id' => Area::query()
                        ->where('nombre', $areaName)
                        ->value('id'),
                ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
