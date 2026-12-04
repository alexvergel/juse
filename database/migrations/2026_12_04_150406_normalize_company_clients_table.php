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
        if (! Schema::hasIndex('company_clients', 'company_clients_company_id_master_client_id_unique')) {
            Schema::table('company_clients', function (Blueprint $table): void {
                $table->unique(['company_id', 'master_client_id']);
            });
        }

        if (Schema::hasIndex('company_clients', 'company_clients_company_id_tax_id_unique')) {
            Schema::table('company_clients', function (Blueprint $table): void {
                $table->dropUnique('company_clients_company_id_tax_id_unique');
            });
        }

        if (Schema::hasIndex('company_clients', 'company_clients_company_id_legal_name_index')) {
            Schema::table('company_clients', function (Blueprint $table): void {
                $table->dropIndex('company_clients_company_id_legal_name_index');
            });
        }

        $legacyColumns = collect([
            'legal_name',
            'tax_id',
            'fiscal_address',
            'email',
            'phone',
        ])->filter(fn (string $column): bool => Schema::hasColumn('company_clients', $column))
            ->all();

        if ($legacyColumns !== []) {
            Schema::table('company_clients', function (Blueprint $table) use ($legacyColumns): void {
                $table->dropColumn($legacyColumns);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_clients', function (Blueprint $table) {
            $table->string('legal_name')->default('');
            $table->string('tax_id', 20)->nullable();
            $table->string('fiscal_address')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
        });

        DB::table('company_clients')
            ->join('master_clients', 'company_clients.master_client_id', '=', 'master_clients.id')
            ->select([
                'company_clients.id as company_client_id',
                'master_clients.legal_name',
                'master_clients.tax_id',
                'master_clients.fiscal_address',
                'master_clients.email',
                'master_clients.phone',
            ])
            ->orderBy('company_clients.id')
            ->chunkById(100, function ($companyClients): void {
                foreach ($companyClients as $companyClient) {
                    DB::table('company_clients')
                        ->where('id', $companyClient->company_client_id)
                        ->update([
                            'legal_name' => $companyClient->legal_name,
                            'tax_id' => $companyClient->tax_id,
                            'fiscal_address' => $companyClient->fiscal_address,
                            'email' => $companyClient->email,
                            'phone' => $companyClient->phone,
                        ]);
                }
            }, 'company_clients.id', 'company_client_id');

        Schema::table('company_clients', function (Blueprint $table): void {
            $table->unique(['company_id', 'tax_id']);
            $table->index(['company_id', 'legal_name']);
        });

        Schema::table('company_clients', function (Blueprint $table): void {
            $table->dropUnique('company_clients_company_id_master_client_id_unique');
        });
    }
};
