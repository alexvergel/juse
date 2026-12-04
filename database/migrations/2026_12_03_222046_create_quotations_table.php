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
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('valuation_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('quotation_number', 50);
            $table->char('currency', 3);
            $table->string('payment_method', 100);
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->unsignedSmallInteger('payment_due_days')->nullable();
            $table->string('delivery_term')->nullable();
            $table->string('delivery_address')->nullable();
            $table->string('request_number', 100)->nullable();
            $table->string('delivery_responsible')->nullable();
            $table->string('issuer_name');
            $table->string('issuer_tax_id', 20)->nullable();
            $table->string('issuer_fiscal_address')->nullable();
            $table->string('issuer_email')->nullable();
            $table->string('issuer_phone', 40)->nullable();
            $table->string('issuer_logo_path')->nullable();
            $table->string('issuer_primary_color', 7)->nullable();
            $table->string('issuer_secondary_color', 7)->nullable();
            $table->string('issuer_layout')->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['company_id', 'quotation_number']);
            $table->index(['company_id', 'issued_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
