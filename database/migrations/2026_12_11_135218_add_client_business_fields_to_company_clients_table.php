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
        Schema::table('company_clients', function (Blueprint $table) {
            $table->string('status', 20)->default('ACTIVO');
            $table->string('productive_site_address')->nullable();
            $table->string('deposit_address')->nullable();
            $table->string('invoice_documents')->nullable();
            $table->string('grr')->nullable();
            $table->string('requester_area')->nullable();
            $table->string('contact_person')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_clients', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'productive_site_address',
                'deposit_address',
                'invoice_documents',
                'grr',
                'requester_area',
                'contact_person',
            ]);
        });
    }
};
