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
        Schema::table('company_clients', function (Blueprint $table) {
            $table->foreignId('master_client_id')
                ->nullable()
                ->after('company_id')
                ->constrained('master_clients')
                ->restrictOnDelete();
        });

        DB::table('company_clients')
            ->orderBy('id')
            ->chunkById(100, function ($companyClients): void {
                foreach ($companyClients as $companyClient) {
                    $taxId = is_string($companyClient->tax_id) && trim($companyClient->tax_id) !== ''
                        ? trim($companyClient->tax_id)
                        : null;
                    $masterClientId = $taxId === null
                        ? null
                        : DB::table('master_clients')->where('tax_id', $taxId)->value('id');

                    if ($masterClientId === null) {
                        $now = now();
                        $masterClientId = DB::table('master_clients')->insertGetId([
                            'legal_name' => $companyClient->legal_name,
                            'tax_id' => $taxId,
                            'fiscal_address' => $companyClient->fiscal_address,
                            'email' => $companyClient->email,
                            'phone' => $companyClient->phone,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    DB::table('company_clients')
                        ->where('id', $companyClient->id)
                        ->update(['master_client_id' => $masterClientId]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_clients', function (Blueprint $table) {
            $table->dropForeign(['master_client_id']);
            $table->dropColumn('master_client_id');
        });
    }
};
