<?php

namespace App\Imports;

use App\Models\Company;
use App\Services\CompanyActivityCatalog;
use App\Services\CompanyLegalEntityType;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class CompaniesImport implements ToCollection, WithChunkReading, WithHeadingRow
{
    /**
     * @var array<string, string>
     */
    private const array HEADING_FIELDS = [
        'estado' => 'is_active',
        'estado_de_la_empresa' => 'is_active',
        'is_active' => 'is_active',
        'razon_social' => 'legal_name',
        'nombre_o_razon_social' => 'legal_name',
        'legal_name' => 'legal_name',
        'ruc' => 'tax_id',
        'tax_id' => 'tax_id',
        'local_alquilado' => 'local_address',
        'direccion_del_local' => 'local_address',
        'direccion_del_local_alquilado' => 'local_address',
        'local_address' => 'local_address',
        'celular' => 'phone',
        'telefono' => 'phone',
        'phone' => 'phone',
        'correo' => 'email',
        'correo_electronico' => 'email',
        'email' => 'email',
        'encargado_de_ventas' => 'sales_contact',
        'sales_contact' => 'sales_contact',
        'domicilio_fiscal' => 'fiscal_address',
        'direccion_completa' => 'fiscal_address',
        'fiscal_address' => 'fiscal_address',
        'tipo_societario' => 'legal_entity_type',
        'legal_entity_type' => 'legal_entity_type',
        'ubigeo_sunat' => 'sunat_ubigeo',
        'sunat_ubigeo' => 'sunat_ubigeo',
        'estado_del_contribuyente' => 'registry_status',
        'registry_status' => 'registry_status',
        'condicion_del_contribuyente' => 'tax_condition',
        'tax_condition' => 'tax_condition',
        'numero_de_trabajadores' => 'employee_count',
        'n_de_trabajadores' => 'employee_count',
        'employee_count' => 'employee_count',
        'dni_del_encargado_de_ventas' => 'sales_contact_dni',
        'sales_contact_dni' => 'sales_contact_dni',
        'fecha_de_ingreso_del_encargado_de_ventas' => 'sales_contact_hired_at',
        'sales_contact_hired_at' => 'sales_contact_hired_at',
        'encargado_del_almacen' => 'warehouse_contact',
        'warehouse_contact' => 'warehouse_contact',
        'dni_del_encargado_del_almacen' => 'warehouse_contact_dni',
        'warehouse_contact_dni' => 'warehouse_contact_dni',
        'fecha_de_ingreso_del_encargado_del_almacen' => 'warehouse_contact_hired_at',
        'warehouse_contact_hired_at' => 'warehouse_contact_hired_at',
        'jefe_de_almacen' => 'warehouse_manager',
        'warehouse_manager' => 'warehouse_manager',
        'dni_del_jefe_de_almacen' => 'warehouse_manager_dni',
        'warehouse_manager_dni' => 'warehouse_manager_dni',
        'fecha_de_ingreso_del_jefe_de_almacen' => 'warehouse_manager_hired_at',
        'warehouse_manager_hired_at' => 'warehouse_manager_hired_at',
        'fecha_de_inicio_de_facturacion' => 'invoice_start_date',
        'invoice_start_date' => 'invoice_start_date',
        'actividad' => 'activity_number',
        'numero_de_actividad' => 'activity_number',
        'actividades_secundarias' => 'activity_number',
        'activity_number' => 'activity_number',
        'actividad_principal' => 'primary_activity_number',
        'primary_activity_number' => 'primary_activity_number',
        'detalle_de_la_actividad' => 'activity_detail',
        'activity_detail' => 'activity_detail',
        'observacion' => 'observation',
        'observation' => 'observation',
        'gerente_general' => 'general_manager',
        'general_manager' => 'general_manager',
        'cargo' => 'general_manager_title',
        'cargo_del_gerente_general' => 'general_manager_title',
        'general_manager_title' => 'general_manager_title',
    ];

    /**
     * @var array<string, bool>
     */
    private array $seenTaxIds = [];

    private int $processedRecords = 0;

    private int $createdRecords = 0;

    private int $updatedRecords = 0;

    public function collection(Collection $collection): void
    {
        $records = [];

        foreach ($collection as $row) {
            $values = $row instanceof Collection ? $row->all() : $row;

            if (! \is_array($values)) {
                throw ValidationException::withMessages([
                    'file' => 'El archivo contiene una fila con un formato no válido.',
                ]);
            }

            $values = $this->normalizeHeadings($values);

            if ($values === []) {
                throw ValidationException::withMessages([
                    'file' => 'La hoja de empresas no contiene columnas reconocidas para importar.',
                ]);
            }

            if (collect($values)->filter(fn (mixed $value): bool => ! blank($value))->isEmpty()) {
                continue;
            }

            $recordNumber = $this->processedRecords + count($records) + 1;
            $record = $this->normalizeRecord($values, $recordNumber);
            $records[] = $record;
        }

        if ($records === []) {
            return;
        }

        $validator = Validator::make($records, [
            '*.is_active' => ['nullable', 'boolean'],
            '*.legal_name' => ['nullable', 'string', 'max:255'],
            '*.tax_id' => ['nullable', 'string', 'regex:/\A\d{11}\z/'],
            '*.local_address' => ['nullable', 'string', 'max:1000'],
            '*.phone' => ['nullable', 'string', 'max:40'],
            '*.email' => ['nullable', 'email', 'max:255'],
            '*.sales_contact' => ['nullable', 'string', 'max:255'],
            '*.fiscal_address' => ['nullable', 'string', 'max:255'],
            '*.general_manager' => ['nullable', 'string', 'max:255'],
            '*.general_manager_title' => ['nullable', 'string', 'max:255'],
            '*.employee_count' => ['nullable', 'integer', 'min:0'],
            '*.sunat_ubigeo' => ['nullable', 'string', 'max:20'],
            '*.registry_status' => ['nullable', 'string', 'max:100'],
            '*.tax_condition' => ['nullable', 'string', 'max:100'],
            '*.sales_contact_dni' => ['nullable', 'regex:/\A[0-9]{8}\z/'],
            '*.sales_contact_hired_at' => ['nullable', 'date_format:Y-m-d'],
            '*.warehouse_contact' => ['nullable', 'string', 'max:255'],
            '*.warehouse_contact_dni' => ['nullable', 'regex:/\A[0-9]{8}\z/'],
            '*.warehouse_contact_hired_at' => ['nullable', 'date_format:Y-m-d'],
            '*.warehouse_manager' => ['nullable', 'string', 'max:255'],
            '*.warehouse_manager_dni' => ['nullable', 'regex:/\A[0-9]{8}\z/'],
            '*.warehouse_manager_hired_at' => ['nullable', 'date_format:Y-m-d'],
            '*.invoice_start_date' => ['nullable', 'date_format:Y-m-d'],
            '*.activity_number' => ['nullable', 'string'],
            '*.activity_detail' => ['nullable', 'string'],
            '*.observation' => ['nullable', 'string'],
        ], [
            '*.legal_name.max' => 'La razón social no puede superar los 255 caracteres.',
            '*.tax_id.regex' => 'El RUC debe contener exactamente 11 dígitos.',
            '*.email.email' => 'El correo no tiene un formato válido.',
            '*.sales_contact_dni.regex' => 'El DNI del encargado de ventas debe contener exactamente 8 dígitos.',
            '*.warehouse_contact_dni.regex' => 'El DNI del encargado del almacén debe contener exactamente 8 dígitos.',
            '*.warehouse_manager_dni.regex' => 'El DNI del jefe de almacén debe contener exactamente 8 dígitos.',
            '*.sales_contact_hired_at.date_format' => 'La fecha de ingreso del encargado de ventas debe usar el formato DD/MM/AAAA o AAAA-MM-DD.',
            '*.warehouse_contact_hired_at.date_format' => 'La fecha de ingreso del encargado del almacén debe usar el formato DD/MM/AAAA o AAAA-MM-DD.',
            '*.warehouse_manager_hired_at.date_format' => 'La fecha de ingreso del jefe de almacén debe usar el formato DD/MM/AAAA o AAAA-MM-DD.',
            '*.invoice_start_date.date_format' => 'La fecha de inicio de facturación debe usar el formato DD/MM/AAAA o AAAA-MM-DD.',
            '*.employee_count.integer' => 'El número de trabajadores debe ser un entero igual o mayor que cero.',
            '*.employee_count.min' => 'El número de trabajadores debe ser igual o mayor que cero.',
        ]);

        if ($validator->fails()) {
            $errorKey = array_key_first($validator->errors()->toArray());
            $recordIndex = (int) strtok((string) $errorKey, '.');
            $companyName = $records[$recordIndex]['legal_name'] ?? 'sin nombre';

            throw ValidationException::withMessages([
                'file' => 'No se importó el Excel. Registro '.($this->processedRecords + $recordIndex + 1).' ('.$companyName.'): '.$validator->errors()->first($errorKey),
            ]);
        }

        foreach ($records as $record) {
            $this->assertUniqueInFile($record);
        }

        foreach ($records as $record) {
            $company = $this->findExistingCompany($record);

            if (! $company instanceof Company && blank($record['legal_name'] ?? null)) {
                $recordNumber = $this->processedRecords + 1;

                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': la razón social es necesaria para registrar una empresa nueva.',
                ]);
            }

            $attributes = $record;

            if ($company instanceof Company) {
                $company->fill($attributes);
                $company->save();
                $this->updatedRecords++;
            } else {
                Company::query()->create($attributes);
                $this->createdRecords++;
            }

            $this->processedRecords++;
        }
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function getProcessedRecords(): int
    {
        return $this->processedRecords;
    }

    public function getCreatedRecords(): int
    {
        return $this->createdRecords;
    }

    public function getUpdatedRecords(): int
    {
        return $this->updatedRecords;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalizeRecord(array $values, int $recordNumber): array
    {
        $record = [];

        foreach ($values as $attribute => $value) {
            if (blank($value) || $attribute === 'legal_entity_type') {
                continue;
            }

            if ($attribute === 'is_active') {
                $record[$attribute] = $this->normalizeCompanyStatus(
                    $value,
                    $recordNumber,
                    $values['legal_name'] ?? null,
                );

                continue;
            }

            if ($attribute === 'tax_id') {
                $record[$attribute] = $this->normalizeTaxId($value);

                continue;
            }

            if ($attribute === 'legal_name') {
                $record[$attribute] = $this->normalizeUppercaseText($value);

                continue;
            }

            if ($attribute === 'email') {
                $record[$attribute] = $this->normalizeText($value);

                continue;
            }

            if ($attribute === 'employee_count') {
                $record[$attribute] = $this->normalizeIntegerValue($value);

                continue;
            }

            if ($attribute === 'primary_activity_number' && ! CompanyActivityCatalog::hasOnlyKnownNumbers($value)) {
                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': la actividad principal contiene un código no reconocido.',
                ]);
            }

            $record[$attribute] = $this->normalizeOptionalValue($attribute, $value);
        }

        if (array_key_exists('activity_number', $record)) {
            if (! CompanyActivityCatalog::hasOnlyKnownNumbers($record['activity_number'])) {
                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': la actividad contiene un código no reconocido.',
                ]);
            }

            $activityNumbers = CompanyActivityCatalog::numbers($record['activity_number']);
            $primaryActivityNumber = $record['primary_activity_number'] ?? array_shift($activityNumbers);
            $activityNumbers = array_values(array_filter(
                $activityNumbers,
                static fn (string $number): bool => $number !== $primaryActivityNumber,
            ));

            if ($primaryActivityNumber !== null) {
                $record['primary_activity_number'] = $primaryActivityNumber;
            }

            $record['activity_number'] = CompanyActivityCatalog::serialize($activityNumbers);

            if (! array_key_exists('activity_detail', $record)) {
                $record['activity_detail'] = CompanyActivityCatalog::detail(
                    $activityNumbers,
                    $primaryActivityNumber,
                );
            }
        }

        if (isset($values['legal_entity_type'])) {
            $legalEntityType = $this->normalizeLegalEntityType($values['legal_entity_type']);

            if (! $legalEntityType instanceof CompanyLegalEntityType) {
                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': el tipo societario no es válido.',
                ]);
            }

            if (isset($record['legal_name'])) {
                $record['legal_name'] = $legalEntityType->appendTo($record['legal_name']);
            }
        }

        return $record;
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalizeHeadings(array $values): array
    {
        $normalized = [];

        foreach ($values as $heading => $value) {
            $heading = Str::slug((string) $heading, '_');
            $attribute = self::HEADING_FIELDS[$heading] ?? null;

            if ($attribute === null) {
                continue;
            }

            if (! array_key_exists($attribute, $normalized) || blank($normalized[$attribute])) {
                $normalized[$attribute] = $value;
            }
        }

        return $normalized;
    }

    private function normalizeCompanyStatus(mixed $value, int $recordNumber, mixed $companyName): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $status = $this->normalizeText($value);
        $status = $status === null
            ? ''
            : Str::of(Str::ascii($status))->upper()->replaceMatches('/[^A-Z0-9]+/', ' ')->squish()->toString();

        if (in_array($status, ['ACTIVO', 'ACTIVA', 'ACTIVE', 'VIGENTE', 'SI', 'TRUE', '1'], true)) {
            return true;
        }

        if (in_array($status, ['BAJA', 'DE BAJA', 'BAJA DE OFICIO', 'INACTIVO', 'INACTIVA', 'INACTIVE', 'NO', 'FALSE', '0'], true)) {
            return false;
        }

        $name = $this->normalizeText($companyName);
        $recordLabel = $name === null ? 'Registro '.$recordNumber : 'Registro '.$recordNumber.' ('.$name.')';

        throw ValidationException::withMessages([
            'file' => 'No se importó el Excel. '.$recordLabel.': el estado debe indicar Activo o De baja.',
        ]);
    }

    private function normalizeOptionalValue(string $attribute, mixed $value): ?string
    {
        if (str_ends_with($attribute, '_hired_at') || $attribute === 'invoice_start_date') {
            return $this->normalizeDate($value);
        }

        if ($attribute === 'employee_count' || str_ends_with($attribute, '_dni')) {
            return $this->normalizeText($value);
        }

        $text = $this->normalizeText($value);

        return $text === null ? null : Str::upper($text);
    }

    private function normalizeIntegerValue(mixed $value): ?string
    {
        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            return sprintf('%.0f', $value);
        }

        return $this->normalizeText($value);
    }

    private function normalizeTaxId(mixed $value): ?string
    {
        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            return sprintf('%.0f', $value);
        }

        $taxId = $this->normalizeText($value);

        if ($taxId !== null && preg_match('/\A(\d{11})\.0+\z/D', $taxId, $matches) === 1) {
            return $matches[1];
        }

        return $taxId;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_int($value) || is_float($value)) {
            return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $text = $this->normalizeText($value);

        if ($text === null) {
            return null;
        }

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $text);
            $errors = DateTimeImmutable::getLastErrors();

            if (
                $date instanceof DateTimeImmutable
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ) {
                return $date->format('Y-m-d');
            }
        }

        return $text;
    }

    private function normalizeLegalEntityType(mixed $value): ?CompanyLegalEntityType
    {
        $text = $this->normalizeText($value);

        if ($text === null) {
            return null;
        }

        foreach (CompanyLegalEntityType::options() as $entityTypeValue => $label) {
            if (
                Str::upper(Str::squish($text)) === Str::upper($entityTypeValue)
                || Str::upper(Str::squish($text)) === Str::upper(Str::squish($label))
            ) {
                return CompanyLegalEntityType::tryFrom($entityTypeValue);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function assertUniqueInFile(array $record): void
    {
        if (! isset($record['tax_id'])) {
            return;
        }

        if (isset($this->seenTaxIds[$record['tax_id']])) {
            throw ValidationException::withMessages([
                'file' => 'El RUC '.$record['tax_id'].' está duplicado en el Excel.',
            ]);
        }

        $this->seenTaxIds[$record['tax_id']] = true;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function findExistingCompany(array $record): ?Company
    {
        if (isset($record['tax_id'])) {
            return Company::query()
                ->where('tax_id', $record['tax_id'])
                ->first();
        }

        if (! isset($record['legal_name'])) {
            return null;
        }

        return Company::query()
            ->where('legal_name', $record['legal_name'])
            ->first();
    }

    private function normalizeText(mixed $value): ?string
    {
        if (! \is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function normalizeUppercaseText(mixed $value): ?string
    {
        $text = $this->normalizeText($value);

        return $text === null ? null : Str::upper($text);
    }
}
