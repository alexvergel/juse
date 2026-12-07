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
        Schema::table('master_products', function (Blueprint $table): void {
            $table->string('rubro')->default('ferreteria');
            $table->index(['rubro', 'type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_products', function (Blueprint $table): void {
            $table->dropIndex(['rubro', 'type', 'is_active']);
            $table->dropColumn('rubro');
        });
    }
};
