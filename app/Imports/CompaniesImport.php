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
    private const array REQUIRED_HEADINGS = [
        'estado',
        'razon_social',
        'ruc',
        'local_alquilado',
        'celular',
        'correo',
        'encargado_de_ventas',
    ];

    /**
     * @var array<string, string>
     */
    private const array HEADING_ALIASES = [
        'direccion_del_local_alquilado' => 'local_alquilado',
        'telefono' => 'celular',
        'correo_electronico' => 'correo',
        'cargo' => 'cargo_del_gerente_general',
        'numero_de_actividad' => 'actividad',
    ];

    /**
     * @var array<string, string>
     */
    private const array OPTIONAL_FIELD_HEADINGS = [
        'domicilio_fiscal' => 'fiscal_address',
        'gerente_general' => 'general_manager',
        'cargo_del_gerente_general' => 'general_manager_title',
        'numero_de_trabajadores' => 'employee_count',
        'dni_del_encargado_de_ventas' => 'sales_contact_dni',
        'fecha_de_ingreso_del_encargado_de_ventas' => 'sales_contact_hired_at',
        'encargado_del_almacen' => 'warehouse_contact',
        'dni_del_encargado_del_almacen' => 'warehouse_contact_dni',
        'fecha_de_ingreso_del_encargado_del_almacen' => 'warehouse_contact_hired_at',
        'jefe_de_almacen' => 'warehouse_manager',
        'dni_del_jefe_de_almacen' => 'warehouse_manager_dni',
        'fecha_de_ingreso_del_jefe_de_almacen' => 'warehouse_manager_hired_at',
        'fecha_de_inicio_de_facturacion' => 'invoice_start_date',
        'actividad' => 'activity_number',
        'observacion' => 'observation',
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

            if (collect($values)->filter(fn (mixed $value): bool => ! blank($value))->isEmpty()) {
                continue;
            }

            $missingHeadings = array_diff(self::REQUIRED_HEADINGS, array_keys($values));

            if ($missingHeadings !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Faltan columnas requeridas en el Excel: '.implode(', ', $missingHeadings).'.',
                ]);
            }

            $record = [
                'source_status' => $this->normalizeStatus($values['estado']),
                'legal_name' => $this->normalizeText($values['razon_social']),
                'tax_id' => $this->normalizeText($values['ruc']),
                'local_address' => $this->normalizeText($values['local_alquilado']),
                'phone' => $this->normalizeText($values['celular']),
                'email' => $this->normalizeText($values['correo']),
                'sales_contact' => $this->normalizeText($values['encargado_de_ventas']),
            ];

            $this->applyOptionalFields(
                $record,
                $values,
                $this->processedRecords + count($records) + 1,
            );

            $records[] = $record;
        }

        if ($records === []) {
            return;
        }

        $validator = Validator::make($records, [
            '*.source_status' => ['required', 'string', 'max:100'],
            '*.legal_name' => ['required', 'string', 'max:255'],
            '*.tax_id' => ['nullable', 'string', 'regex:/\A\d{11}\z/'],
            '*.local_address' => ['nullable', 'string', 'max:1000'],
            '*.phone' => ['nullable', 'string', 'max:40'],
            '*.email' => ['nullable', 'email', 'max:255'],
            '*.sales_contact' => ['nullable', 'string', 'max:255'],
            '*.fiscal_address' => ['nullable', 'string', 'max:255'],
            '*.general_manager' => ['nullable', 'string', 'max:255'],
            '*.general_manager_title' => ['nullable', 'string', 'max:255'],
            '*.employee_count' => ['nullable', 'integer', 'min:0'],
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
            '*.source_status.required' => 'El estado es obligatorio.',
            '*.legal_name.required' => 'La razón social es obligatoria.',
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
            $attributes = [
                'legal_name' => $record['legal_name'],
                'tax_id' => $record['tax_id'],
                'local_address' => $record['local_address'],
                'phone' => $record['phone'],
                'email' => $record['email'],
                'sales_contact' => $record['sales_contact'],
                'is_active' => $record['source_status'] === 'ACTIVO',
            ];

            foreach (self::OPTIONAL_FIELD_HEADINGS as $attribute) {
                if (array_key_exists($attribute, $record)) {
                    $attributes[$attribute] = $record[$attribute];
                }
            }

            if (array_key_exists('primary_activity_number', $record)) {
                $attributes['primary_activity_number'] = $record['primary_activity_number'];
            }

            if (array_key_exists('activity_detail', $record)) {
                $attributes['activity_detail'] = $record['activity_detail'];
            }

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
     * @param  array<string, mixed>  $record
     * @param  array<int|string, mixed>  $values
     */
    private function applyOptionalFields(array &$record, array $values, int $recordNumber): void
    {
        foreach (self::OPTIONAL_FIELD_HEADINGS as $heading => $attribute) {
            if (! array_key_exists($heading, $values) || blank($values[$heading])) {
                continue;
            }

            if ($attribute === 'activity_number') {
                if (! CompanyActivityCatalog::hasOnlyKnownNumbers($values[$heading])) {
                    throw ValidationException::withMessages([
                        'file' => 'No se importó el Excel. Registro '.$recordNumber.' ('.$record['legal_name'].'): la actividad contiene un código no reconocido.',
                    ]);
                }

                $activityNumbers = CompanyActivityCatalog::numbers($values[$heading]);

                if ($activityNumbers !== []) {
                    $primaryActivityNumber = array_shift($activityNumbers);
                    $record['primary_activity_number'] = $primaryActivityNumber;
                    $record['activity_number'] = CompanyActivityCatalog::serialize($activityNumbers);
                    $record['activity_detail'] = CompanyActivityCatalog::detail(
                        $activityNumbers,
                        $primaryActivityNumber,
                    );
                }

                continue;
            }

            $record[$attribute] = $this->normalizeOptionalValue($attribute, $values[$heading]);
        }

        if (blank($values['tipo_societario'] ?? null)) {
            return;
        }

        $legalEntityType = $this->normalizeLegalEntityType($values['tipo_societario']);

        if (! $legalEntityType instanceof CompanyLegalEntityType) {
            throw ValidationException::withMessages([
                'file' => 'No se importó el Excel. Registro '.$recordNumber.' ('.$record['legal_name'].'): el tipo societario no es válido.',
            ]);
        }

        if ($record['legal_name'] !== null) {
            $record['legal_name'] = $legalEntityType->appendTo($record['legal_name']);
        }
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalizeHeadings(array $values): array
    {
        $normalized = [];

        foreach ($values as $heading => $value) {
            $heading = (string) $heading;
            $canonicalHeading = self::HEADING_ALIASES[$heading] ?? $heading;
            $normalized[$canonicalHeading] = $value;
        }

        return $normalized;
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
     * @param  array{tax_id: ?string}  $record
     */
    private function assertUniqueInFile(array $record): void
    {
        if ($record['tax_id'] === null) {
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
     * @param  array{legal_name: ?string, tax_id: ?string}  $record
     */
    private function findExistingCompany(array $record): ?Company
    {
        if ($record['tax_id'] !== null) {
            return Company::query()
                ->where('tax_id', $record['tax_id'])
                ->first();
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

    private function normalizeStatus(mixed $value): ?string
    {
        $text = $this->normalizeText($value);

        return $text === null ? null : Str::upper(Str::squish($text));
    }
}
