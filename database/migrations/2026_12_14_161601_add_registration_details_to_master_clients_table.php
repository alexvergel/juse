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
        Schema::table('master_clients', function (Blueprint $table): void {
            $table->unsignedInteger('employee_count')->nullable();
            $table->text('primary_activity')->nullable();
            $table->text('secondary_activity')->nullable();
            $table->text('reinfo')->nullable();
            $table->text('tax_registry_status')->nullable();
            $table->text('productive_site_address')->nullable();
            $table->text('deposit_address')->nullable();
            $table->text('invoice_documents')->nullable();
            $table->text('grr')->nullable();
            $table->text('transport_assumed_by')->nullable();
            $table->text('email_password')->nullable();
            $table->text('requester_area')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_person_dni', 8)->nullable();
            $table->string('manager')->nullable();
            $table->text('notes')->nullable();
            $table->date('record_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_clients', function (Blueprint $table): void {
            $table->dropColumn([
                'employee_count',
                'primary_activity',
                'secondary_activity',
                'reinfo',
                'tax_registry_status',
                'productive_site_address',
                'deposit_address',
                'invoice_documents',
                'grr',
                'transport_assumed_by',
                'email_password',
                'requester_area',
                'contact_person',
                'contact_person_dni',
                'manager',
                'notes',
                'record_date',
            ]);
        });
    }
};
