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
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('company_code', 30)->nullable()->unique()->after('id');
            $table->string('status', 100)->default('ACTIVO')->after('legal_name');
            $table->text('local_address')->nullable()->after('fiscal_address');
            $table->string('sales_contact')->nullable()->after('phone');
        });

        DB::table('companies')
            ->where('is_active', false)
            ->update(['status' => 'INACTIVA']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropUnique(['company_code']);
            $table->dropColumn(['company_code', 'status', 'local_address', 'sales_contact']);
        });
    }
};
