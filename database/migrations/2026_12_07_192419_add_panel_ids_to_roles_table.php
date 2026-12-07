<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->json('panel_ids')->nullable()->after('area_id');
        });

        $administrationAreaIds = DB::table('areas')
            ->whereIn('nombre', ['Administración', 'Catálogo'])
            ->pluck('id')
            ->all();

        $quotationPermissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', [
                'clients.view',
                'company_catalog.view',
                'valuations.view',
                'valuations.create',
            ])
            ->pluck('id');

        $quotationRoleIds = DB::table('role_has_permissions')
            ->whereIn('permission_id', $quotationPermissionIds)
            ->pluck('role_id')
            ->all();

        $roles = DB::table('roles')
            ->select('id', 'name', 'area_id')
            ->get();

        foreach ($roles as $role) {
            $panelIds = [];

            if (
                in_array($role->name, ['super_admin', 'admin_empresa', 'catalog_manager'], true)
                || in_array($role->area_id ?? null, $administrationAreaIds)
            ) {
                $panelIds[] = 'administracion';
            }

            if (
                in_array($role->name, ['super_admin', 'admin_empresa'], true)
                || in_array($role->id, $quotationRoleIds)
            ) {
                $panelIds[] = 'cotizacion';
            }

            if ($panelIds !== []) {
                DB::table('roles')
                    ->where('id', $role->id)
                    ->update(['panel_ids' => json_encode($panelIds, JSON_THROW_ON_ERROR)]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('panel_ids');
        });
    }
};
