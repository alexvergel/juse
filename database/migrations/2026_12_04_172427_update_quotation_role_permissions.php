<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->setRolePermission('ventas', 'company_catalog.manage', grant: true);
        $this->setRolePermission('ventas', 'clients.manage', grant: false);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->setRolePermission('ventas', 'company_catalog.manage', grant: false);
        $this->setRolePermission('ventas', 'clients.manage', grant: true);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function setRolePermission(string $roleName, string $permissionName, bool $grant): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $rolePivotKey = $columnNames['role_pivot_key'] ?? 'role_id';
        $permissionPivotKey = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $roleId = DB::table($tableNames['roles'])
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->value('id');
        $permissionId = DB::table($tableNames['permissions'])
            ->where('name', $permissionName)
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId === null || $permissionId === null) {
            return;
        }

        $rolePermission = DB::table($tableNames['role_has_permissions'])
            ->where($rolePivotKey, $roleId)
            ->where($permissionPivotKey, $permissionId);

        if ($grant) {
            $rolePermission->insertOrIgnore([
                $rolePivotKey => $roleId,
                $permissionPivotKey => $permissionId,
            ]);

            return;
        }

        $rolePermission->delete();
    }
};
