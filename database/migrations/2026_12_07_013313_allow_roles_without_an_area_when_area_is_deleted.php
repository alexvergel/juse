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
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['area_id']);
            $table->foreign('area_id')
                ->references('id')
                ->on('areas')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['area_id']);
            $table->foreign('area_id')
                ->references('id')
                ->on('areas')
                ->restrictOnDelete();
        });
    }
};
