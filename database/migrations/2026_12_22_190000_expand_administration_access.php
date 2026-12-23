<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    private const MODULES = ['marketing' => ['lead', 'campaign'], 'sistemas' => ['ticket', 'asset', 'license', 'service', 'backup']];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
        });
        foreach (self::MODULES as $panel => $modules) {
            $permissions = [];
            foreach ($modules as $kind) {
                foreach (['create', 'update'] as $action) {
                    $permissions[] = Permission::findOrCreate("$kind.$action", 'web');
                }
            }
            foreach (Role::where('guard_name', 'web')->get() as $role) {
                if ($role->hasPanelAccess($panel)) {
                    $role->givePermissionTo($permissions);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::MODULES as $modules) {
            foreach ($modules as $kind) {
                Permission::where('guard_name', 'web')->whereIn('name', ["$kind.create", "$kind.update"])->get()->each->delete();
            }
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['last_login_at', 'suspended_at']));
    }
};
