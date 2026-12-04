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
        Schema::create('valuations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_client_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('client_name');
            $table->string('client_tax_id', 20)->nullable();
            $table->string('client_fiscal_address')->nullable();
            $table->string('client_email')->nullable();
            $table->string('client_phone', 40)->nullable();
            $table->decimal('exchange_rate', 16, 6);
            $table->decimal('tax_rate', 5, 2);
            $table->decimal('subtotal_pen', 16, 4);
            $table->decimal('tax_pen', 16, 4);
            $table->decimal('total_pen', 16, 4);
            $table->decimal('subtotal_usd', 16, 4);
            $table->decimal('tax_usd', 16, 4);
            $table->decimal('total_usd', 16, 4);
            $table->decimal('total_weight', 16, 4);
            $table->string('status', 20)->default('saved');
            $table->timestamp('valued_at');
            $table->timestamps();

            $table->index(['company_id', 'company_client_id', 'valued_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('valuations');
    }
};
