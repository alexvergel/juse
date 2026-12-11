<?php

namespace App\Imports;

use App\Models\MasterClient;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MasterClientsImport implements ToCollection, WithChunkReading, WithHeadingRow
{
    private const array REQUIRED_HEADINGS = [
        'id_cliente',
        'estado_empresa',
        'razon_social',
        'ruc',
        'domicilio_fiscal',
        'pr_sproductiva',
        'de_deposito',
        'factura_y_documentos',
        'grr',
        'celular',
        'correo',
        'solicitantearea',
        'encargado',
    ];

    /**
     * @var array<string, string>
     */
    private const array HEADING_ALIASES = [
        'solicitante_area' => 'solicitantearea',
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

            if (collect($values)->filter(fn (mixed $value): bool => ! blank($value))->isEmpty()) {
                continue;
            }

            $missingHeadings = array_diff(self::REQUIRED_HEADINGS, array_keys($values));

            if ($missingHeadings !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Faltan columnas requeridas en el Excel: '.implode(', ', $missingHeadings).'.',
                ]);
            }

            $records[] = [
                'legal_name' => $this->normalizeUppercaseText($values['razon_social']),
                'tax_id' => $this->normalizeTaxId($values['ruc']),
                'fiscal_address' => $this->normalizeUppercaseText($values['domicilio_fiscal']),
                'phone' => $this->normalizeUppercaseText($values['celular']),
                'email' => $this->normalizeText($values['correo']),
            ];
        }

        if ($records === []) {
            return;
        }

        $validator = Validator::make($records, [
            '*.legal_name' => ['required', 'string', 'max:255'],
            '*.tax_id' => ['nullable', 'string', 'regex:/\A\d{11}\z/'],
            '*.fiscal_address' => ['nullable', 'string', 'max:255'],
            '*.phone' => ['nullable', 'string', 'max:40'],
            '*.email' => ['nullable', 'email', 'max:255'],
        ], [
            '*.legal_name.required' => 'La razón social es obligatoria.',
            '*.tax_id.regex' => 'El RUC debe contener exactamente 11 dígitos.',
            '*.email.email' => 'El correo no tiene un formato válido.',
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
            $clientKey = $record['tax_id'] === null
                ? 'name:'.Str::lower($record['legal_name'])
                : 'ruc:'.$record['tax_id'];

            if (isset($this->seenClients[$clientKey])) {
                $identifier = $record['tax_id'] ?? $record['legal_name'];

                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.($this->processedRecords + $recordIndex + 1).': el cliente '.$identifier.' está duplicado en el archivo.',
                ]);
            }

            $this->seenClients[$clientKey] = true;
        }

        foreach ($records as $recordIndex => $record) {
            $recordNumber = $this->processedRecords + $recordIndex + 1;
            $masterClient = $this->findMasterClient($record);

            if ($masterClient instanceof MasterClient && ! $this->canManageMasterClient($masterClient)) {
                throw ValidationException::withMessages([
                    'file' => 'No se importó el Excel. Registro '.$recordNumber.': no tienes permiso para actualizar los datos de este cliente.',
                ]);
            }

            if (! $masterClient instanceof MasterClient) {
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
            $heading = (string) $heading;
            $canonicalHeading = self::HEADING_ALIASES[$heading] ?? $heading;
            $normalized[$canonicalHeading] = $value;
        }

        return $normalized;
    }

    /**
     * @param  array{legal_name: string, tax_id: ?string}  $record
     */
    private function findMasterClient(array $record): ?MasterClient
    {
        if ($record['tax_id'] !== null) {
            $masterClient = MasterClient::query()
                ->where('tax_id', $record['tax_id'])
                ->first();

            if ($masterClient instanceof MasterClient) {
                return $masterClient;
            }
        }

        if ($record['tax_id'] === null) {
            return MasterClient::query()
                ->where('legal_name', $record['legal_name'])
                ->whereNull('tax_id')
                ->first();
        }

        return null;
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
