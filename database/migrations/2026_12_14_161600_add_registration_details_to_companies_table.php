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
        Schema::table('companies', function (Blueprint $table): void {
            $table->unsignedInteger('employee_count')->nullable();
            $table->string('registry_status')->nullable();
            $table->text('email_password')->nullable();
            $table->string('sales_contact_dni', 8)->nullable();
            $table->date('sales_contact_hired_at')->nullable();
            $table->string('warehouse_contact')->nullable();
            $table->string('warehouse_contact_dni', 8)->nullable();
            $table->date('warehouse_contact_hired_at')->nullable();
            $table->string('warehouse_manager')->nullable();
            $table->string('warehouse_manager_dni', 8)->nullable();
            $table->date('warehouse_manager_hired_at')->nullable();
            $table->string('general_manager')->nullable();
            $table->string('general_manager_title')->nullable();
            $table->date('invoice_start_date')->nullable();
            $table->text('business_activity')->nullable();
            $table->text('provisional_branch')->nullable();
            $table->string('activity_number', 100)->nullable();
            $table->text('activity_detail')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn([
                'employee_count',
                'registry_status',
                'email_password',
                'sales_contact_dni',
                'sales_contact_hired_at',
                'warehouse_contact',
                'warehouse_contact_dni',
                'warehouse_contact_hired_at',
                'warehouse_manager',
                'warehouse_manager_dni',
                'warehouse_manager_hired_at',
                'general_manager',
                'general_manager_title',
                'invoice_start_date',
                'business_activity',
                'provisional_branch',
                'activity_number',
                'activity_detail',
            ]);
        });
    }
};
