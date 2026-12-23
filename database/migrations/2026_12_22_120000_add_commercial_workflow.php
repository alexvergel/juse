<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valuation_drafts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->longText('payload');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });

        Schema::table('quotations', function (Blueprint $table) {
            $table->string('status', 24)->default('issued');
            $table->unsignedBigInteger('series_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->date('expires_on')->nullable();
            $table->unique(['series_id', 'version']);
        });

        DB::table('quotations')
            ->whereNotNull('validity_days')->whereNotNull('issued_at')
            ->select(['id', 'issued_at', 'validity_days'])
            ->chunkById(250, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('quotations')->where('id', $row->id)->update([
                        'expires_on' => Carbon::parse($row->issued_at)->addDays((int) $row->validity_days)->toDateString(),
                    ]);
                }
            });

        Schema::create('quotation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('status', 24);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_events');
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropUnique(['series_id', 'version']);
            $table->dropColumn(['series_id', 'version', 'status', 'expires_on']);
        });
        Schema::dropIfExists('valuation_drafts');
    }
};
