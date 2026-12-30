<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_asset_links', function (Blueprint $table): void {
            $table->string('seals_url', 500)->nullable()->after('business_card_url');
            $table->string('fanpage_url', 500)->nullable()->after('website_url');
            $table->string('format_quotation_url', 500)->nullable()->after('letterhead_url');
            $table->string('format_requisition_url', 500)->nullable()->after('format_quotation_url');
            $table->string('format_purchase_order_url', 500)->nullable()->after('format_requisition_url');
            $table->string('format_warehouse_exit_url', 500)->nullable()->after('format_purchase_order_url');
            $table->string('format_warehouse_entry_url', 500)->nullable()->after('format_warehouse_exit_url');
        });

        DB::table('marketing_asset_links')
            ->whereNotNull('quotation_format_url')
            ->update(['format_quotation_url' => DB::raw('quotation_format_url')]);

        Schema::table('marketing_asset_links', function (Blueprint $table): void {
            $table->dropColumn([
                'quotation_format_url',
                'quotation_list_url',
                'banner_url',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('marketing_asset_links', function (Blueprint $table): void {
            $table->string('quotation_format_url', 500)->nullable()->after('letterhead_url');
            $table->string('quotation_list_url', 500)->nullable()->after('quotation_format_url');
            $table->string('banner_url', 500)->nullable()->after('quotation_list_url');
        });

        DB::table('marketing_asset_links')
            ->whereNotNull('format_quotation_url')
            ->update(['quotation_format_url' => DB::raw('format_quotation_url')]);

        Schema::table('marketing_asset_links', function (Blueprint $table): void {
            $table->dropColumn([
                'seals_url',
                'fanpage_url',
                'format_quotation_url',
                'format_requisition_url',
                'format_purchase_order_url',
                'format_warehouse_exit_url',
                'format_warehouse_entry_url',
            ]);
        });
    }
};
