<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyRucLookup;
use App\Models\MasterClient;
use Illuminate\Support\Str;

class RucLookupSynchronizer
{
    public function sync(Company|MasterClient $record): void
    {
        $taxId = $record->getAttribute('tax_id');

        if (! is_string($taxId) || preg_match('/\A[0-9]{11}\z/', $taxId) !== 1) {
            return;
        }

        $lookup = CompanyRucLookup::query()->where('tax_id', $taxId)->first();
        $mainData = $lookup instanceof CompanyRucLookup ? $lookup->main_data : [];
        $establishmentsError = null;
        $representativesError = null;

        if ($record instanceof Company) {
            $mainData = $this->mergeCompanyData($record, $mainData);
            $mainData['company_record'] = $record->toArray();
            $establishments = $record->ruc_establishments ?? [];
            $representatives = $record->ruc_representatives ?? [];
        } else {
            $mainData = $this->mergeMasterClientData($record, $mainData);
            $mainData['client_record'] = $record->toArray();
            $establishments = $lookup instanceof CompanyRucLookup ? $lookup->establishments : [];
            $representatives = $lookup instanceof CompanyRucLookup ? $lookup->representatives : [];
            $establishmentsError = $lookup instanceof CompanyRucLookup
                ? $lookup->establishments_error
                : null;
            $representativesError = $lookup instanceof CompanyRucLookup
                ? $lookup->representatives_error
                : null;
        }

        CompanyRucLookup::query()->updateOrCreate(
            ['tax_id' => $taxId],
            [
                'main_data' => $mainData,
                'establishments' => $establishments,
                'representatives' => $representatives,
                'establishments_error' => $establishmentsError,
                'representatives_error' => $representativesError,
                'fetched_at' => now(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $mainData
     * @return array<string, mixed>
     */
    private function mergeCompanyData(Company $company, array $mainData): array
    {
        $mainData = $this->mergeText($mainData, 'ruc', $company->tax_id);
        $mainData = $this->mergeText($mainData, 'nombre_o_razon_social', $company->legal_name);
        $mainData = $this->mergeText($mainData, 'direccion_completa', $company->fiscal_address);
        $mainData = $this->mergeText($mainData, 'direccion', $company->local_address);
        $mainData = $this->mergeText($mainData, 'estado', $company->registry_status);
        $mainData = $this->mergeText($mainData, 'condicion', $company->tax_condition);
        $mainData = $this->mergeText($mainData, 'ubigeo_sunat', $company->sunat_ubigeo);
        $mainData = $this->mergeText($mainData, 'ubigeo', $company->sunat_ubigeo_13);
        $mainData = $this->mergeText($mainData, 'es_buen_contribuyente', $company->is_good_taxpayer);

        $activities = is_array($mainData['actividades_economicas'] ?? null)
            ? $mainData['actividades_economicas']
            : [];

        if (is_numeric($company->employee_count) && (int) $company->employee_count >= 0) {
            $activities['numero_trabajadores'] = (int) $company->employee_count;
        }

        $primaryDescription = CompanyActivityCatalog::description($company->primary_activity_number);

        if ($primaryDescription !== null) {
            $activities['actividad_economica_rev4_principal'] = $primaryDescription;
        }

        $secondaryNumbers = CompanyActivityCatalog::numbers($company->activity_number);

        if ($secondaryNumbers !== []) {
            $secondaryDescription = CompanyActivityCatalog::description($secondaryNumbers[0]);

            if ($secondaryDescription !== null) {
                $activities['actividad_economica_rev3_secundaria'] = $secondaryDescription;
            }
        }

        if ($activities !== []) {
            $mainData['actividades_economicas'] = $activities;
        }

        return $mainData;
    }

    /**
     * @param  array<string, mixed>  $mainData
     * @return array<string, mixed>
     */
    private function mergeMasterClientData(MasterClient $client, array $mainData): array
    {
        $mainData = $this->mergeText($mainData, 'ruc', $client->tax_id);
        $mainData = $this->mergeText($mainData, 'nombre_o_razon_social', $client->legal_name);
        $mainData = $this->mergeText($mainData, 'direccion_completa', $client->fiscal_address);

        $registryStatus = $client->tax_registry_status;

        if (is_string($registryStatus) && trim($registryStatus) !== '') {
            $statusParts = array_map('trim', explode(' - ', $registryStatus, 2));
            $mainData = $this->mergeText($mainData, 'estado', $statusParts[0] ?? null);
            $mainData = $this->mergeText($mainData, 'condicion', $statusParts[1] ?? null);
        }

        $activities = is_array($mainData['actividades_economicas'] ?? null)
            ? $mainData['actividades_economicas']
            : [];

        if (is_numeric($client->employee_count) && (int) $client->employee_count >= 0) {
            $activities['numero_trabajadores'] = (int) $client->employee_count;
        }

        $activities = $this->mergeText($activities, 'actividad_economica_rev4_principal', $client->primary_activity);
        $activities = $this->mergeText($activities, 'actividad_economica_rev3_secundaria', $client->secondary_activity);

        if ($activities !== []) {
            $mainData['actividades_economicas'] = $activities;
        }

        return $mainData;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function mergeText(array $data, string $key, mixed $value): array
    {
        if (is_string($value) && Str::squish($value) !== '') {
            $data[$key] = Str::squish($value);
        }

        return $data;
    }
}
