<?php

namespace App\Services\Formats;

use DOMDocument;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use ZipArchive;

class Workbook
{
    public static function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }

    // Se trabaja sobre una copia privada. Excel puede aplicar un único estilo hasta XFD.
    public function prepare(string $path): Spreadsheet
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            self::invalid('El archivo debe ser un libro de Excel válido (.xlsx).');
        }
        try {
            $size = 0;
            $sheets = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $name = $entry['name'];
                $size += $entry['size'];
                if ($size > 24 * 1024 * 1024 || $zip->numFiles > 500) {
                    self::invalid('El contenido del libro es demasiado grande. Reduce las hojas o imágenes.');
                }
                if (preg_match('~vbaProject|externalLinks/|embeddings/|activeX/|connections\.xml|macrosheets/|queryTables/|\.\./~i', $name)) {
                    self::invalid('Guarda una copia sin macros, objetos incrustados ni conexiones externas.');
                }
                if (preg_match('~^xl/worksheets/[^/]+\.xml$~i', $name)) {
                    $sheets[] = $name;
                }
                if (str_ends_with($name, '.rels') || str_ends_with($name, '.xml')) {
                    $xml = $zip->getFromIndex($i);
                    if (preg_match('~<!DOCTYPE|<!ENTITY|TargetMode\s*=\s*["\']External|(?:WEBSERVICE|HYPERLINK|RTD|DDE)\s*\(~i', $xml)) {
                        self::invalid('Elimina los enlaces externos y las conexiones del libro antes de subirlo.');
                    }
                }
            }
            if (! $sheets || count($sheets) > 10) {
                self::invalid('Usa un libro .xlsx con un máximo de 10 hojas.');
            }
            $cells = 0;
            foreach ($sheets as $name) {
                $doc = new DOMDocument;
                if (! @$doc->loadXML($zip->getFromName($name), LIBXML_NONET)) {
                    self::invalid('No se pudo leer una hoja del archivo.');
                }
                $max = 1;
                foreach ($doc->getElementsByTagName('c') as $cell) {
                    [$column, $row] = Coordinate::indexesFromString($cell->getAttribute('r'));
                    $max = max($column, $max);
                    if (++$cells > 50000 || $row > 3000 || $max > 128) {
                        self::invalid('El formato excede 3000 filas, 128 columnas o 50 000 celdas. Elimina las filas y columnas sin uso.');
                    }
                }
                foreach ($doc->getElementsByTagName('mergeCell') as $merge) {
                    [, [$col, $row]] = Coordinate::rangeBoundaries($merge->getAttribute('ref'));
                    if ($col > 128 || $row > 3000) {
                        self::invalid('El rango combinado excede los límites del formato.');
                    }
                    $max = max($max, $col);
                }
                $changed = false;
                foreach (iterator_to_array($doc->getElementsByTagName('col')) as $col) {
                    if ((int) $col->getAttribute('max') > max(128, $max)) {
                        if ((int) $col->getAttribute('min') > $max) {
                            $col->parentNode->removeChild($col);
                        } else {
                            $col->setAttribute('max', (string) $max);
                        }
                        $changed = true;
                    }
                }
                if ($changed) {
                    $zip->addFromString($name, $doc->saveXML());
                }
            }
        } finally {
            $zip->close();
        }

        return (new Xlsx)->load($path);
    }

    public function preview(Spreadsheet $book): string
    {
        $sheet = $book->getActiveSheet();
        if ($sheet->getHighestRow() * Coordinate::columnIndexFromString($sheet->getHighestColumn()) > 60000) {
            self::invalid('La hoja activa es demasiado extensa para previsualizarla. Elimina los rangos vacíos.');
        }
        // El generador HTML omite las imágenes ancladas dentro de una celda combinada.
        foreach ($sheet->getDrawingCollection() as $image) {
            if ($image->getCoordinates() === 'B6' && isset($sheet->getMergeCells()['B5:D6'])) {
                $image->setCoordinates('B7');
            }
        }
        $sheet->setShowGridlines(false);
        $writer = new Html($book);
        $writer->setSheetIndex($book->getActiveSheetIndex())->setEmbedImages(true)->setPreCalculateFormulas(false);
        $html = $writer->generateHtmlAll();

        return str_replace('</head>', '<style>body{background:white;margin:16px}table{zoom:.53;width:max-content;table-layout:fixed}td{overflow-wrap:normal}@media(min-width:1200px){table{zoom:.75}}</style></head>', $html);
    }
}
