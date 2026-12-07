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
            $table->string('family')->nullable();
            $table->string('subfamily')->nullable();
            $table->string('product_category')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_products', function (Blueprint $table): void {
            $table->dropColumn(['family', 'subfamily', 'product_category']);
        });
    }
};
