<?php

namespace App\Services\Formats;

use App\Models\Company;
use App\Models\Quotation;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;

class QuotationTemplate
{
    public const REQUIRED = ['numero', 'fecha', 'empresa', 'ruc_empresa', 'cliente', 'ruc_cliente', 'moneda', 'subtotal', 'igv', 'total'];

    public const OPTIONAL = ['direccion_empresa', 'correo_empresa', 'telefono_empresa', 'direccion_cliente', 'correo_cliente', 'telefono_cliente', 'pago', 'entrega', 'lugar_entrega', 'validez', 'plazo_pago', 'solicitud', 'responsable'];

    public const ITEMS = ['item', 'codigo', 'descripcion', 'unidad', 'cantidad', 'precio', 'importe'];

    public function detect(Worksheet $sheet, Company $company): array
    {
        $map = $this->markers($sheet);
        if (! $map) {
            return (new QuotationLabels($sheet))->read($company);
        }
        $missing = array_diff([...self::REQUIRED, ...self::ITEMS], array_keys($map));
        if ($missing) {
            Workbook::invalid('Faltan marcadores en la hoja activa: '.implode(', ', $missing).'.');
        }
        $rows = array_map(fn ($key) => Coordinate::indexesFromString($map[$key])[1], self::ITEMS);
        if (count(array_unique($rows)) !== 1) {
            Workbook::invalid('Coloca todos los marcadores de productos en una misma fila.');
        }
        foreach ($sheet->getMergeCells() as $range) {
            [, $end] = Coordinate::rangeBoundaries($range);
            [$start] = Coordinate::rangeBoundaries($range);
            if ($start[1] <= $rows[0] && $end[1] >= $rows[0] && $start[1] !== $end[1]) {
                Workbook::invalid('La fila de productos solo admite combinaciones horizontales.');
            }
        }

        $columns = [];
        foreach (self::ITEMS as $key) {
            $columns[$key] = Coordinate::coordinateFromString($map[$key])[0];
            unset($map[$key]);
        }

        return ['mode' => 'markers', 'fields' => $map, 'columns' => $columns, 'first' => $rows[0], 'capacity' => 1, 'prefix' => [], 'gross' => false];

    }

    private function markers(Worksheet $sheet): array
    {
        $map = [];
        foreach ($sheet->getCellCollection()->getCoordinates() as $cell) {
            $text = trim((string) $sheet->getCell($cell)->getValue());
            if (preg_match('/^\{\{([^{}]+)\}\}$/u', $text, $match)) {
                $key = $match[1];
                if (isset($map[$key]) || ! in_array($key, [...self::REQUIRED, ...self::OPTIONAL, ...self::ITEMS], true)) {
                    Workbook::invalid('Marcador repetido o desconocido en '.$cell.'.');
                }
                $map[$key] = $cell;
            }
        }

        return $map;
    }

    public function write(Quotation $quote, string $source, string $layout, string $destination, ?array $mapping = null): void
    {
        $book = (new Xlsx)->load($source);
        try {
            $sheet = $book->getActiveSheet();
            $valuation = $quote->valuation;
            $items = $valuation->items->sortBy('id')->values();
            $pen = $quote->currency === 'PEN';
            $currency = $pen ? 'pen' : 'usd';
            $money = ($pen ? '"S/" ' : '"$" ').'#,##0.00';
            $mapping ??= $this->detect($sheet, new Company(['legal_name' => $quote->issuer_name, 'tax_id' => $quote->issuer_tax_id]));
            $map = $mapping['fields'];
            $columns = $mapping['columns'];
            $first = $mapping['first'];
            $capacity = $mapping['capacity'];
            $gross = $mapping['gross'];
            $extra = max(0, $items->count() - $capacity);
            if (! empty($mapping['print']) && $mapping['print'] !== $sheet->getPageSetup()->getPrintArea()) {
                $sheet->getPageSetup()->setPrintArea($mapping['print'])->setFitToWidth(1)->setFitToHeight(1);
            }
            if ($extra) {
                $last = $first + $capacity - 1;
                $this->extend($sheet, $last, $extra);
                foreach ($map as $key => $address) {
                    [$column, $row] = Coordinate::coordinateFromString($address);
                    if ($row > $last) {
                        $map[$key] = $column.($row + $extra);
                    }
                }
                $sheet->getPageSetup()->setFitToHeight(0);
            }
            if ($layout !== 'markers') {
                $sheet->setSelectedCell('A1');
                $suffix = $gross ? 'CON IGV' : 'SIN IGV';
                $this->put($sheet, $columns['precio'].($first - 1), 'P. UNIT. '.$suffix);
                $this->put($sheet, $columns['importe'].($first - 1), 'IMPORTE '.$suffix);
            }
            $days = fn ($value) => $value === null ? '' : $value.' días';
            $data = [
                'dia' => $quote->issued_at->format('d'), 'mes' => $quote->issued_at->format('m'),
                'anio' => $quote->issued_at->format('Y'), 'anio_corto' => $quote->issued_at->format('y'),
                'contacto_empresa' => "{$quote->issuer_phone}   |   Email: {$quote->issuer_email}",
                'datos_empresa' => "{$quote->issuer_fiscal_address}\nTeléfono: {$quote->issuer_phone}\nEmail: {$quote->issuer_email}",
                'etiqueta_igv' => 'IGV ('.(float) $valuation->tax_rate.'%)', 'guia' => null, 'transporte' => null,
                'numero' => $quote->quotation_number, 'fecha' => $quote->issued_at->format('d/m/Y'),
                'empresa' => $quote->issuer_name, 'ruc_empresa' => $quote->issuer_tax_id,
                'direccion_empresa' => $quote->issuer_fiscal_address, 'correo_empresa' => $quote->issuer_email,
                'telefono_empresa' => $quote->issuer_phone, 'cliente' => $valuation->client_name,
                'ruc_cliente' => $valuation->client_tax_id, 'direccion_cliente' => $valuation->client_fiscal_address,
                'correo_cliente' => $valuation->client_email, 'telefono_cliente' => $valuation->client_phone,
                'moneda' => $pen ? 'SOLES' : 'DÓLARES', 'pago' => $quote->payment_method,
                'entrega' => $quote->delivery_term, 'lugar_entrega' => $quote->delivery_address,
                'validez' => $days($quote->validity_days), 'plazo_pago' => $days($quote->payment_due_days),
                'solicitud' => $quote->request_number, 'responsable' => $quote->delivery_responsible,
                'subtotal' => (float) $valuation->{'subtotal_'.$currency}, 'igv' => (float) $valuation->{'tax_'.$currency},
                'total' => (float) $valuation->{'total_'.$currency},
            ];
            foreach ($data as $key => $value) {
                if (isset($map[$key])) {
                    if (isset($mapping['prefix'][$key])) {
                        $value = $mapping['prefix'][$key].$value;
                    }
                    $this->put($sheet, $map[$key], $value, is_float($value) ? $money : null);
                }
            }
            for ($i = 0; $i < max($capacity, $items->count()); $i++) {
                $item = $items->get($i);
                $values = $item ? [
                    'item' => $i + 1, 'codigo' => $item->product_code, 'descripcion' => $item->product_description,
                    'unidad' => $item->unit_of_measure, 'cantidad' => (float) $item->quantity,
                    'precio' => (float) $item->{($gross ? 'unit_price_' : 'unit_net_').$currency}, 'importe' => (float) $item->{($gross ? 'line_total_' : 'line_subtotal_').$currency},
                ] : [];
                foreach ($columns as $key => $column) {
                    $this->put($sheet, $column.($first + $i), $values[$key] ?? null, in_array($key, ['precio', 'importe'], true) ? $money : null);
                }
            }
            $writer = new Writer($book);
            $writer->setPreCalculateFormulas(false)->save($destination);
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function put(Worksheet $sheet, string $address, mixed $value, ?string $format = null): void
    {
        $number = is_float($value) || is_int($value);
        $sheet->setCellValueExplicit($address, $value, $value === null ? DataType::TYPE_NULL : ($number ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING));
        if ($format) {
            $sheet->getStyle($address)->getNumberFormat()->setFormatCode($format);
        }
        if (is_string($value) && str_contains($value, "\n")) {
            $sheet->getStyle($address)->getAlignment()->setWrapText(true);
        } elseif (is_string($value)) {
            $sheet->getStyle($address)->getAlignment()->setWrapText(false)->setShrinkToFit(true);
        }
    }

    private function extend(Worksheet $sheet, int $last, int $extra): void
    {
        $ranges = [];
        foreach ($sheet->getMergeCells() as $range) {
            [[$a,$top],[$b,$bottom]] = Coordinate::rangeBoundaries($range);
            if ($top === $last && $bottom === $last) {
                $ranges[] = [$a, $b];
            }
        }
        $sheet->insertNewRowBefore($last + 1, $extra);
        for ($row = $last + 1; $row <= $last + $extra; $row++) {
            $sheet->getRowDimension($row)->setRowHeight($sheet->getRowDimension($last)->getRowHeight());
            foreach ($ranges as [$a,$b]) {
                $sheet->mergeCells([$a, $row, $b, $row]);
            }
        }
    }
}
