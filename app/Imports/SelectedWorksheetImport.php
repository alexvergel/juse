<?php

namespace App\Imports;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SelectedWorksheetImport implements Import, WithChunkReading, WithMultipleSheets
{
    private function __construct(
        private int $worksheetIndex,
        private Import $sheetImport,
    ) {}

    /**
     * @param  list<string>  $acceptedNames
     */
    public static function forWorkbook(
        string $filePath,
        array $acceptedNames,
        string $recordType,
        Import $sheetImport,
        ?Closure $configureSelectedSheet = null,
    ): self {
        $reader = IOFactory::createReaderForFile($filePath);
        $worksheetNames = $reader->listWorksheetNames($filePath);

        if (count($worksheetNames) === 1) {
            $configureSelectedSheet?->__invoke(0);

            return new self(0, $sheetImport);
        }

        $acceptedSheetNames = implode('» o «', $acceptedNames);
        $acceptedNames = array_map(
            static fn (string $name): string => self::normalizeWorksheetName($name),
            $acceptedNames,
        );
        $matchingIndices = [];

        foreach ($worksheetNames as $index => $worksheetName) {
            if (in_array(self::normalizeWorksheetName($worksheetName), $acceptedNames, true)) {
                $matchingIndices[] = $index;
            }
        }

        if ($matchingIndices === []) {
            throw ValidationException::withMessages([
                'file' => "No se encontró una hoja de {$recordType}. En archivos con varias hojas, nombra la hoja de datos «{$acceptedSheetNames}».",
            ]);
        }

        if (count($matchingIndices) > 1) {
            throw ValidationException::withMessages([
                'file' => "El archivo contiene varias hojas de {$recordType}. Deja solo una con el nombre «{$acceptedSheetNames}» para evitar una importación ambigua.",
            ]);
        }

        $worksheetIndex = $matchingIndices[0];
        $configureSelectedSheet?->__invoke($worksheetIndex);

        return new self($worksheetIndex, $sheetImport);
    }

    public function sheets(): array
    {
        return [$this->worksheetIndex => $this->sheetImport];
    }

    public function chunkSize(): int
    {
        return 500;
    }

    private static function normalizeWorksheetName(string $name): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($name))) ?? '';
    }
}
