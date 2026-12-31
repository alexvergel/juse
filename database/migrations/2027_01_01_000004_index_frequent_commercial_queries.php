<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'company_products' => ['catalog_active_entries', ['company_id', 'is_active', 'id']],
        'master_products' => ['catalog_category_filter', ['product_category', 'type', 'is_active', 'rubro']],
        'valuations' => ['company_recent_valuations', ['company_id', 'valued_at']],
        'valuation_drafts' => ['employee_recent_drafts', ['user_id', 'company_id', 'updated_at']],
        'notifications' => ['recipient_unread_notifications', ['notifiable_type', 'notifiable_id', 'read_at', 'created_at']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => [$name, $columns]) {
            Schema::table($table, fn (Blueprint $schema) => $schema->index($columns, $name));
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => [$name]) {
            Schema::table($table, fn (Blueprint $schema) => $schema->dropIndex($name));
        }
    }
};
