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
        Schema::create('product_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_client_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_product_id')->constrained()->restrictOnDelete();
            $table->foreignId('previous_valuation_id')->constrained('valuations')->restrictOnDelete();
            $table->foreignId('valuation_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('reason');
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->index(['company_id', 'company_client_id', 'company_product_id', 'unlocked_at'], 'product_unlocks_scope_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_unlocks');
    }
};
