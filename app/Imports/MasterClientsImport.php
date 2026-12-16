<?php

namespace App\Imports;

use App\Models\MasterClient;
use App\Models\User;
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

class MasterClientsImport implements ToCollection, WithChunkReading, WithHeadingRow
{
    private const array HEADING_FIELDS = [
        'nombre_completo_razon_social' => 'legal_name',
        'nombre_o_razon_social' => 'legal_name',
        'razon_social' => 'legal_name',
        'legal_name' => 'legal_name',
        'estado' => 'status',
        'estado_empresa' => 'status',
        'status' => 'status',
        'ruc' => 'tax_id',
        'tax_id' => 'tax_id',
        'dni' => 'dni',
        'phone' => 'phone',
        'celular' => 'phone',
        'telefono' => 'phone',
        'fiscal_address' => 'fiscal_address',
        'domicilio_fiscal' => 'fiscal_address',
        'direccion_fiscal' => 'fiscal_address',
        'email' => 'email',
        'correo' => 'email',
        'correo_electronico' => 'email',
        'employee_count' => 'employee_count',
        'numero_de_trabajadores' => 'employee_count',
        'n_de_trabajadores' => 'employee_count',
        'primary_activity' => 'primary_activity',
        'actividad_primaria' => 'primary_activity',
        'actividad_principal' => 'primary_activity',
        'secondary_activity' => 'secondary_activity',
        'actividad_secundaria' => 'secondary_activity',
        'reinfo' => 'reinfo',
        'tax_registry_status' => 'tax_registry_status',
        'estado_en_padrones' => 'tax_registry_status',
        'productive_site_address' => 'productive_site_address',
        'pr_s_productiva' => 'productive_site_address',
        'direccion_de_la_sede_productiva' => 'productive_site_address',
        'deposit_address' => 'deposit_address',
        'de_deposito' => 'deposit_address',
        'direccion_del_deposito' => 'deposit_address',
        'invoice_documents' => 'invoice_documents',
        'factura_y_documentos' => 'invoice_documents',
        'grr' => 'grr',
        'transport_assumed_by' => 'transport_assumed_by',
        'transporte_asumido_por' => 'transport_assumed_by',
        'requester_area' => 'requester_area',
        'solicitante_area' => 'requester_area',
        'solicitantearea' => 'requester_area',
        'contact_person' => 'contact_person',
        'encargado' => 'contact_person',
        'contact_person_dni' => 'contact_person_dni',
        'dni_del_encargado' => 'contact_person_dni',
        'manager' => 'manager',
        'gerente' => 'manager',
        'record_date' => 'record_date',
        'fecha' => 'record_date',
        'fecha_de_registro' => 'record_date',
        'notes' => 'notes',
        'observacion' => 'notes',
        'observaciones' => 'notes',
    ];

    /**
     * @var array<string, bool>
     */
    private array $seenClients = [];

    private int $processedRecords = 0;

    private int $createdRecords = 0;

    private int $updatedRecords = 0;

    public function __construct(
        private User $user,
    ) {}

    public function collection(Collection $collection): void
    {
        $records = [];

        foreach ($collection as $row) {
            $values = $row instanceof Collection ? $row->all() : $row;

            if (! is_array($values)) {
                throw ValidationException::withMessages([
                    'file' => 'El archivo contiene una fila con un formato no válido.',
                ]);
            }

            $values = $this->normalizeHeadings($values);

            if ($values === []) {
                throw ValidationException::withMessages([
                    'file' => 'La hoja de clientes no contiene columnas reconocidas para importar.',
                ]);
            }

            if (collect($values)->filter(fn (mixed $value): bool => ! blank($value))->isEmpty()) {
                continue;
            }

            $recordNumber = $this->processedRecords + count($records) + 1;
            $records[] = $this->normalizeRecord($values, $recordNumber);
        }

        if ($records === []) {
            return;
        }

        $validator = Validator::make($records, [
            '*.legal_name' => ['nullable', 'string', 'max:255'],
            '*.tax_id' => ['nullable', 'string', 'regex:/\A\d{11}\z/'],
            '*.dni' => ['nullable', 'regex:/\A\d{8}\z/'],
            '*.fiscal_address' => ['nullable', 'string', 'max:255'],
            '*.phone' => ['nullable', 'string', 'max:40'],
            '*.email' => ['nullable', 'email', 'max:255'],
            '*.status' => ['nullable', 'in:ACTIVO,REVISION,BAJA'],
            '*.employee_count' => ['nullable', 'integer', 'min:0'],
            '*.contact_person_dni' => ['nullable', 'regex:/\A\d{8}\z/'],
            '*.record_date' => ['nullable', 'date_format:Y-m-d'],
        ], [
            '*.legal_name.max' => 'El nombre o razón social no puede superar los 255 caracteres.',
            '*.tax_id.regex' => 'El RUC debe contener exactamente 11 dígitos.',
            '*.dni.regex' => 'El DNI debe contener exactamente 8 dígitos.',
            '*.email.email' => 'El correo no tiene un formato válido.',
            '*.employee_count.integer' => 'El número de trabajadores debe ser un entero igual o mayor que cero.',
            '*.employee_count.min' => 'El número de trabajadores debe ser igual o mayor que cero.',
            '*.contact_person_dni.regex' => 'El DNI del encargado debe contener exactamente 8 dígitos.',
            '*.record_date.date_format' => 'La fecha debe usar el formato DD/MM/AAAA o AAAA-MM-DD.',
        ]);

        if ($validator->fails()) {
            $errorKey = array_key_first($validator->errors()->toArray());
            $recordIndex = (int) strtok((string) $errorKey, '.');
            $clientName = $records[$recordIndex]['legal_name'] ?? 'sin nombre';

            throw ValidationException::withMessages([
                'file' => 'No se importó el Excel. Registro '.($this->processedRecords + $recordIndex + 1).' ('.$clientName.'): '.$validator->errors()->first($errorKey),
            ]);
        }

        foreach ($records as $recordIndex => $record) {
            $clientKey = $this->clientIdentityKey(
                $record,
                $this->processedRecords + $recordIndex + 1,
            );

            if (isset($this->seenClients[$clientKey])) {
                $identifier = $record['tax_id'] ?? $record['dni'] ?? $record['legal_name'] ?? 'sin identificador';

                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.($this->processedRecords + $recordIndex + 1).': el cliente '.$identifier.' está duplicado en el archivo.',
                ]);
            }

            $this->seenClients[$clientKey] = true;
        }

        foreach ($records as $recordIndex => $record) {
            $recordNumber = $this->processedRecords + $recordIndex + 1;
            $masterClient = $this->findMasterClient($record);

            if (! $masterClient instanceof MasterClient && blank($record['legal_name'] ?? null)) {
                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': el nombre o razón social es necesario para registrar un cliente nuevo.',
                ]);
            }

            if ($masterClient instanceof MasterClient && ! $this->canManageMasterClient($masterClient)) {
                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': no tienes permiso para actualizar los datos de este cliente.',
                ]);
            }

            if (! $masterClient instanceof MasterClient) {
                $record['status'] ??= MasterClient::STATUS_ACTIVE;

                MasterClient::query()->create([
                    'created_by' => $this->user->getKey(),
                    ...$record,
                ]);
                $this->createdRecords++;
            } else {
                $masterClient->update($record);
                $this->updatedRecords++;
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

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalizeRecord(array $values, int $recordNumber): array
    {
        $record = [];

        foreach ($values as $attribute => $value) {
            if (blank($value)) {
                continue;
            }

            $record[$attribute] = match ($attribute) {
                'legal_name',
                'fiscal_address',
                'phone',
                'primary_activity',
                'secondary_activity',
                'reinfo',
                'tax_registry_status',
                'productive_site_address',
                'deposit_address',
                'invoice_documents',
                'grr',
                'transport_assumed_by',
                'requester_area',
                'contact_person',
                'manager',
                'notes' => $this->normalizeUppercaseText($value),
                'tax_id' => $this->normalizeTaxId($value),
                'dni',
                'contact_person_dni' => $this->normalizeDni($value),
                'email' => $this->normalizeText($value),
                'employee_count' => $this->normalizeIntegerValue($value),
                'record_date' => $this->normalizeDate($value),
                'status' => $this->normalizeStatus($value, $recordNumber, $values['legal_name'] ?? null),
                default => $this->normalizeUppercaseText($value),
            };
        }

        return $record;
    }

    private function clientIdentityKey(array $record, int $recordNumber): string
    {
        foreach (['tax_id' => 'ruc:', 'dni' => 'dni:'] as $attribute => $prefix) {
            if (isset($record[$attribute])) {
                return $prefix.$record[$attribute];
            }
        }

        if (isset($record['legal_name'])) {
            return 'name:'.Str::lower($record['legal_name']);
        }

        throw ValidationException::withMessages([
            'file' => 'No se importó el Excel. Registro '.$recordNumber.': incluye el RUC, el DNI o el nombre del cliente para identificarlo.',
        ]);
    }

    private function normalizeStatus(mixed $value, int $recordNumber, mixed $clientName): string
    {
        $status = $this->normalizeText($value);
        $status = $status === null
            ? ''
            : Str::of(Str::ascii($status))->upper()->replaceMatches('/[^A-Z0-9]+/', ' ')->squish()->toString();

        if (in_array($status, ['ACTIVO', 'ACTIVA', 'ACTIVE', 'VIGENTE'], true)) {
            return MasterClient::STATUS_ACTIVE;
        }

        if (in_array($status, ['REVISION', 'EN REVISION'], true)) {
            return MasterClient::STATUS_REVIEW;
        }

        if (in_array($status, ['BAJA', 'DE BAJA', 'INACTIVO', 'INACTIVA', 'INACTIVE'], true)) {
            return MasterClient::STATUS_INACTIVE;
        }

        $name = $this->normalizeUppercaseText($clientName);
        $recordLabel = $name === null ? 'Registro '.$recordNumber : 'Registro '.$recordNumber.' ('.$name.')';

        throw ValidationException::withMessages([
            'file' => 'No se importó el Excel. '.$recordLabel.': el estado debe ser Activo, En revisión o De baja.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function findMasterClient(array $record): ?MasterClient
    {
        if (isset($record['tax_id'])) {
            $masterClient = MasterClient::query()
                ->where('tax_id', $record['tax_id'])
                ->first();

            return $masterClient instanceof MasterClient ? $masterClient : null;
        }

        if (isset($record['dni'])) {
            $masterClient = MasterClient::query()
                ->where('dni', $record['dni'])
                ->first();

            return $masterClient instanceof MasterClient ? $masterClient : null;
        }

        if (isset($record['legal_name'])) {
            return MasterClient::query()
                ->where('legal_name', $record['legal_name'])
                ->whereNull('tax_id')
                ->first();
        }

        return null;
    }

    private function normalizeDni(mixed $value): ?string
    {
        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            $value = sprintf('%.0f', $value);
        }

        $dni = $this->normalizeText($value);

        if ($dni !== null && ctype_digit($dni) && strlen($dni) < 8) {
            return str_pad($dni, 8, '0', STR_PAD_LEFT);
        }

        return $dni;
    }

    private function normalizeIntegerValue(mixed $value): ?string
    {
        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            return sprintf('%.0f', $value);
        }

        return $this->normalizeText($value);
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

    private function canManageMasterClient(MasterClient $masterClient): bool
    {
        return $this->user->hasRole('super_admin')
            || $masterClient->created_by === $this->user->getKey()
            || $masterClient->companyClients()
                ->whereIn(
                    'company_id',
                    $this->user->accessibleCompanies(['clients.manage'])->select('companies.id'),
                )
                ->exists();
    }

    private function normalizeText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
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
