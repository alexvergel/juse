<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_unlock_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_client_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_product_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consumed_by_valuation_id')->nullable()->constrained('valuations')->nullOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(
                ['company_id', 'company_client_id', 'company_product_id', 'requested_by', 'status'],
                'unlock_requests_lookup_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_unlock_requests');
    }
};
