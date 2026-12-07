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
        Schema::create('quotation_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('quotation_layout')->nullable();
            $table->decimal('tax_rate', 5, 2)->default(18.00);
            $table->unsignedSmallInteger('product_block_days')->default(10);
            $table->timestamps();
        });

        $companySettings = DB::table('companies')
            ->orderBy('id')
            ->first(['quotation_layout', 'tax_rate', 'product_block_days']);

        $settings = [
            'quotation_layout' => $companySettings?->quotation_layout,
            'tax_rate' => $companySettings?->tax_rate ?? 18.00,
            'product_block_days' => $companySettings?->product_block_days ?? 10,
        ];

        DB::table('quotation_settings')->insert([
            'id' => 1,
            ...$settings,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('companies')->update($settings);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotation_settings');
    }
};
