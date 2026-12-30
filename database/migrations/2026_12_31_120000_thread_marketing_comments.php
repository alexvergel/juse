<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_link_changes', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->index()->constrained('marketing_link_changes');
        });
    }

    public function down(): void
    {
        Schema::table('marketing_link_changes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
