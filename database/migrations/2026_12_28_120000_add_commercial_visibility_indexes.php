<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('valuations', function (Blueprint $table): void {
            $table->index(['company_id', 'created_by', 'valued_at'], 'valuations_company_owner_valued_idx');
        });

        Schema::table('quotations', function (Blueprint $table): void {
            $table->index(['company_id', 'created_by', 'issued_at'], 'quotations_company_owner_issued_idx');
        });

        Schema::table('product_unlocks', function (Blueprint $table): void {
            $table->index(['company_id', 'user_id', 'unlocked_at'], 'product_unlocks_company_user_unlocked_idx');
        });
    }

    public function down(): void
    {
        Schema::table('valuations', function (Blueprint $table): void {
            $table->dropIndex('valuations_company_owner_valued_idx');
        });

        Schema::table('quotations', function (Blueprint $table): void {
            $table->dropIndex('quotations_company_owner_issued_idx');
        });

        Schema::table('product_unlocks', function (Blueprint $table): void {
            $table->dropIndex('product_unlocks_company_user_unlocked_idx');
        });
    }
};
