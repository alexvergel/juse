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
        Schema::create('company_ruc_lookups', function (Blueprint $table) {
            $table->id();
            $table->string('tax_id', 11)->unique();
            $table->json('main_data');
            $table->json('establishments');
            $table->json('representatives');
            $table->text('establishments_error')->nullable();
            $table->text('representatives_error')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_ruc_lookups');
    }
};
