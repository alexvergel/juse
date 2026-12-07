<?php

namespace App\Imports;

use App\Models\MasterProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MasterProductsImport implements ToCollection, WithChunkReading, WithHeadingRow
{
    private const array REQUIRED_HEADINGS = [
        'familia',
        'subfamilia',
        'tipo',
        'codigo',
        'unidad',
        'descripcion',
        'precio',
        'peso',
    ];

    /**
     * @var array<string, bool>
     */
    private array $seenCodes = [];

    private int $processedRecords = 0;

    private int $createdRecords = 0;

    private int $updatedRecords = 0;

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
                'rubro' => $this->normalizeRubro($values['rubro'] ?? null),
                'family' => $this->normalizeText($values['familia']),
                'subfamily' => $this->normalizeText($values['subfamilia']),
                'product_category' => $this->normalizeText($values['tipo']),
                'code' => $this->normalizeText($values['codigo']),
                'price_pen' => $this->normalizeNumericValue($values['precio']),
                'unit_of_measure' => $this->normalizeText($values['unidad']),
                'description' => $this->normalizeText($values['descripcion']),
                'unit_weight' => $this->normalizeNumericValue($values['peso']),
            ];
        }

        if ($records === []) {
            return;
        }

        $validator = Validator::make($records, [
            '*.rubro' => ['required', 'string', Rule::in(array_keys(MasterProduct::RUBROS))],
            '*.family' => ['nullable', 'string', 'max:255'],
            '*.subfamily' => ['nullable', 'string', 'max:255'],
            '*.product_category' => ['nullable', 'string', 'max:255'],
            '*.code' => ['required', 'string', 'max:255'],
            '*.price_pen' => ['required', 'numeric', 'min:0'],
            '*.unit_of_measure' => ['nullable', 'string', 'max:30'],
            '*.description' => ['required', 'string'],
            '*.unit_weight' => ['nullable', 'numeric', 'min:0'],
        ], [
            '*.code.required' => 'El código es obligatorio.',
            '*.rubro.in' => 'El rubro no es válido. Usa uno de los rubros disponibles.',
            '*.description.required' => 'La descripción es obligatoria.',
            '*.price_pen.required' => 'El precio en soles es obligatorio.',
            '*.price_pen.numeric' => 'El precio en soles debe ser numérico.',
            '*.price_pen.min' => 'El precio en soles no puede ser negativo.',
            '*.unit_weight.numeric' => 'El peso debe ser numérico.',
            '*.unit_weight.min' => 'El peso no puede ser negativo.',
        ]);

        if ($validator->fails()) {
            $errorKey = array_key_first($validator->errors()->toArray());
            $recordIndex = (int) strtok((string) $errorKey, '.');
            $code = $records[$recordIndex]['code'] ?? 'sin código';

            throw ValidationException::withMessages([
                'file' => 'No se importó el Excel. Registro '.($this->processedRecords + $recordIndex + 1).' (código '.$code.'): '.$validator->errors()->first($errorKey),
            ]);
        }

        foreach ($records as $record) {
            $normalizedCode = Str::lower($record['code']);

            if (isset($this->seenCodes[$normalizedCode])) {
                throw ValidationException::withMessages([
                    'file' => 'El código '.$record['code'].' está duplicado en el Excel.',
                ]);
            }

            $this->seenCodes[$normalizedCode] = true;
        }

        $codes = array_column($records, 'code');
        $existingCodes = MasterProduct::query()
            ->where('type', 'product')
            ->whereIn('code', $codes)
            ->pluck('code')
            ->map(fn (string $code): string => Str::lower($code))
            ->all();
        $existingCodes = array_fill_keys($existingCodes, true);
        $timestamp = now();

        $masterProductRows = array_map(fn (array $record): array => [
            'type' => 'product',
            'code' => $record['code'],
            'rubro' => $record['rubro'],
            'family' => $record['family'],
            'subfamily' => $record['subfamily'],
            'product_category' => $record['product_category'],
            'price_pen' => $this->normalizeDecimal($record['price_pen']),
            'unit_of_measure' => $record['unit_of_measure'],
            'description' => $record['description'],
            'unit_weight' => $this->normalizeDecimalOrNull($record['unit_weight']),
            'is_active' => true,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ], $records);

        MasterProduct::query()->upsert(
            $masterProductRows,
            ['type', 'code'],
            ['rubro', 'family', 'subfamily', 'product_category', 'price_pen', 'unit_of_measure', 'description', 'unit_weight', 'updated_at'],
        );

        $this->createdRecords += count($records) - count($existingCodes);
        $this->updatedRecords += count($existingCodes);
        $this->processedRecords += count($records);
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

    private function normalizeText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function normalizeRubro(mixed $value): string
    {
        $rubro = $this->normalizeText($value);

        return $rubro === null
            ? MasterProduct::DEFAULT_RUBRO
            : Str::slug($rubro, '_');
    }

    private function normalizeDecimalOrNull(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return $this->normalizeDecimal($value);
    }

    private function normalizeDecimal(mixed $value): string
    {
        return number_format((float) $value, 4, '.', '');
    }

    private function normalizeNumericValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = preg_replace('/\s+/u', '', trim($value)) ?? trim($value);

        if ($value === '') {
            return null;
        }

        $commaPosition = strrpos($value, ',');
        $dotPosition = strrpos($value, '.');

        if ($commaPosition !== false && $dotPosition !== false) {
            if ($commaPosition > $dotPosition) {
                return str_replace(',', '.', str_replace('.', '', $value));
            }

            return str_replace(',', '', $value);
        }

        if ($commaPosition !== false) {
            if (preg_match('/^[-+]?\d{1,3}(?:,\d{3})+$/D', $value) === 1) {
                return str_replace(',', '', $value);
            }

            return str_replace(',', '.', $value);
        }

        return $value;
    }
}
