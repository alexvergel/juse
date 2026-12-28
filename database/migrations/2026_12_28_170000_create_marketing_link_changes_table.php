<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_link_changes', function (Blueprint $table): void {
            $table->id();
            $table->string('linkable_type');
            $table->unsignedBigInteger('linkable_id');
            $table->index(['linkable_type', 'linkable_id', 'id'], 'marketing_history_target');
            $table->string('field', 64);
            $table->text('previous_value')->nullable();
            $table->text('new_value')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('restored_from_id')->nullable();
            $table->timestamp('created_at');
        });

        Permission::findOrCreate('marketing.history', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_link_changes');
        Permission::where('guard_name', 'web')->where('name', 'marketing.history')->first()?->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
