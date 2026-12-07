<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('area_company', function (Blueprint $table) {
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['area_id', 'company_id']);
        });

        DB::table('company_user')
            ->join('roles', 'roles.id', '=', 'company_user.role_id')
            ->where('company_user.is_active', true)
            ->whereNotNull('roles.area_id')
            ->select([
                'roles.area_id',
                'company_user.company_id',
                'company_user.id as membership_id',
            ])
            ->chunkById(500, function ($memberships): void {
                $now = now();

                DB::table('area_company')->insertOrIgnore(
                    $memberships
                        ->map(fn (object $membership): array => [
                            'area_id' => $membership->area_id,
                            'company_id' => $membership->company_id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ])
                        ->all(),
                );
            }, 'company_user.id', 'membership_id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('area_company');
    }
};
