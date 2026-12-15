<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('sunat_ubigeo', 20)->nullable()->after('tax_condition');
            $table->string('sunat_ubigeo_13', 30)->nullable()->after('sunat_ubigeo');
            $table->string('is_good_taxpayer', 2)->nullable()->after('sunat_ubigeo_13');
            $table->json('ruc_establishments')->nullable()->after('provisional_branch');
            $table->json('ruc_representatives')->nullable()->after('ruc_establishments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'sunat_ubigeo',
                'sunat_ubigeo_13',
                'is_good_taxpayer',
                'ruc_establishments',
                'ruc_representatives',
            ]);
        });
    }
};
