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
            $table->foreignId('area_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->restrictOnDelete();
        });

        $areas = [
            ['nombre' => 'Administración', 'descripcion' => 'Administración general del sistema y la empresa.'],
            ['nombre' => 'Cotización', 'descripcion' => 'Valorización, cotizaciones y gestión de productos asignados.'],
            ['nombre' => 'Catálogo', 'descripcion' => 'Administración del catálogo maestro de productos y repuestos.'],
            ['nombre' => 'Compras', 'descripcion' => 'Funciones del área de compras.'],
            ['nombre' => 'Logística', 'descripcion' => 'Funciones del área de logística.'],
            ['nombre' => 'Contabilidad', 'descripcion' => 'Funciones del área de contabilidad.'],
            ['nombre' => 'General', 'descripcion' => 'Roles sin un área específica.'],
        ];

        foreach ($areas as $area) {
            DB::table('areas')->insertOrIgnore([
                ...$area,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $areaIds = DB::table('areas')->pluck('id', 'nombre');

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
            if (! isset($areaIds[$areaName])) {
                continue;
            }

            DB::table('roles')
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->update(['area_id' => $areaIds[$areaName]]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });

        Schema::dropIfExists('areas');
    }
};
