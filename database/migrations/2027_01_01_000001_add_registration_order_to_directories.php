<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['companies', 'master_clients'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->unsignedInteger('historical_position')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['companies', 'master_clients'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn('historical_position'));
        }
    }
};
