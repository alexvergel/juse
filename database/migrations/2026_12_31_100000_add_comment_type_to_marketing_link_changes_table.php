<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_link_changes', function (Blueprint $table): void {
            $table->string('type', 16)->default('change')->after('id');
            $table->text('body')->nullable()->after('restored_from_id');
        });
    }

    public function down(): void
    {
        Schema::table('marketing_link_changes', function (Blueprint $table): void {
            $table->dropColumn(['type', 'body']);
        });
    }
};
