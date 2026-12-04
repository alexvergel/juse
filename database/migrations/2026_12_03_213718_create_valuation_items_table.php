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
        Schema::create('valuation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('valuation_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_product_id')->constrained()->restrictOnDelete();
            $table->foreignId('master_product_id')->constrained()->restrictOnDelete();
            $table->string('product_code');
            $table->text('product_description');
            $table->string('unit_of_measure', 30)->nullable();
            $table->decimal('quantity', 16, 4);
            $table->decimal('unit_weight', 16, 4)->nullable();
            $table->decimal('source_price', 16, 4);
            $table->char('source_currency', 3);
            $table->decimal('unit_price_pen', 16, 4);
            $table->decimal('unit_net_pen', 16, 4);
            $table->decimal('line_subtotal_pen', 16, 4);
            $table->decimal('line_tax_pen', 16, 4);
            $table->decimal('line_total_pen', 16, 4);
            $table->decimal('unit_price_usd', 16, 4);
            $table->decimal('unit_net_usd', 16, 4);
            $table->decimal('line_subtotal_usd', 16, 4);
            $table->decimal('line_tax_usd', 16, 4);
            $table->decimal('line_total_usd', 16, 4);
            $table->decimal('total_weight', 16, 4)->nullable();
            $table->timestamps();

            $table->unique(['valuation_id', 'company_product_id']);
            $table->index(['company_product_id', 'valuation_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('valuation_items');
    }
};
