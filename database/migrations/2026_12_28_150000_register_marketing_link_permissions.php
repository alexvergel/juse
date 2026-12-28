<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const NAMES = ['marketing.companies', 'marketing.clients', 'marketing.delete'];

    public function up(): void
    {
        foreach (self::NAMES as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', 'web')->whereIn('name', self::NAMES)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
