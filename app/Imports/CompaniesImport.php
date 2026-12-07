<?php

namespace App\Imports;

use App\Models\Company;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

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
                'source_status' => $this->normalizeStatus($values['estado']),
                'legal_name' => $this->normalizeText($values['razon_social']),
                'tax_id' => $this->normalizeText($values['ruc']),
                'local_address' => $this->normalizeText($values['local_alquilado']),
                'phone' => $this->normalizeText($values['celular']),
                'email' => $this->normalizeText($values['correo']),
                'sales_contact' => $this->normalizeText($values['encargado_de_ventas']),
            ];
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
        ], [
            '*.source_status.required' => 'El estado es obligatorio.',
            '*.legal_name.required' => 'La razón social es obligatoria.',
            '*.tax_id.regex' => 'El RUC debe contener exactamente 11 dígitos.',
            '*.email.email' => 'El correo no tiene un formato válido.',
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
