<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_asset_links', function (Blueprint $table): void {
            $table->id();
            $table->morphs('linkable');
            $table->string('logo_url', 500)->nullable();
            $table->string('letterhead_url', 500)->nullable();
            $table->string('quotation_format_url', 500)->nullable();
            $table->string('quotation_list_url', 500)->nullable();
            $table->string('banner_url', 500)->nullable();
            $table->string('brochure_url', 500)->nullable();
            $table->string('business_card_url', 500)->nullable();
            $table->string('flyer_url', 500)->nullable();
            $table->string('cover_letter_url', 500)->nullable();
            $table->string('bank_card_url', 500)->nullable();
            $table->string('binder_spine_url', 500)->nullable();
            $table->string('website_url', 500)->nullable();
            $table->string('promo_video_url', 500)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['linkable_type', 'linkable_id'], 'marketing_asset_links_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_asset_links');
    }
};
