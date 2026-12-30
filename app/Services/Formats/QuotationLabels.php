<?php

namespace App\Services\Formats;

use App\Models\Company;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class QuotationLabels
{
    private const COLUMNS = [
        'item' => ['N', 'NO', 'NRO', 'NUMERO', 'NUM', 'LISTA', 'ITEM', 'IT', 'ORDEN'],
        'codigo' => ['CODIGO', 'COD', 'COD PRODUCTO', 'CODIGO DE PRODUCTO', 'SKU'],
        'descripcion' => ['DESCRIPCION', 'PRODUCTO DESCRIPCION', 'DESCRIPCION PRODUCTO', 'DESCRIPCION DEL BIEN', 'DESCRIPCION DEL ARTICULO', 'DESCRIPCION DE BIENES Y SERVICIOS', 'DESCRIPCION DEL PRODUCTO', 'DESCRIPCION DE PRODUCTO', 'DETALLE', 'PRODUCTO', 'ARTICULO', 'BIEN O SERVICIO', 'CONCEPTO'],
        'unidad' => ['U M', 'UM', 'UND', 'UNID', 'UNIDAD', 'UNIDAD DE MEDIDA', 'UNID MEDIDA'],
        'cantidad' => ['CANTIDAD', 'CANT', 'CANTIDADES', 'CANT SOLICITADA', 'QTY'],
        'precio' => ['PRECIO UNITARIO', 'P UNITARIO', 'P UNIT', 'PRECIO UNIT', 'P U', 'PU', 'VALOR UNITARIO', 'V UNITARIO', 'PRECIO'],
        'importe' => ['PRECIO TOTAL', 'P TOTAL', 'P T', 'TOTAL', 'IMPORTE', 'MONTO', 'VALOR TOTAL', 'SUBTOTAL', 'SUB TOTAL', 'IMPORTE TOTAL'],
    ];

    private array $text = [];

    private array $ends = [];

    private array $fields = [];

    private array $prefix = [];

    public function __construct(private Worksheet $sheet)
    {
        foreach ($sheet->getMergeCells() as $range) {
            [$anchor] = explode(':', $range);
            $this->ends[$anchor] = Coordinate::rangeBoundaries($range)[1];
        }
        foreach ($sheet->getCellCollection()->getCoordinates() as $address) {
            $value = trim((string) $sheet->getCell($address)->getValue());
            if ($value !== '' && ! str_starts_with($value, '=')) {
                $this->text[$address] = $value;
            }
        }
    }

    private static function normalize(string $label): string
    {
        $label = Str::ascii(mb_strtoupper(str_replace(['°', 'º'], ' ', $label)));
        $label = preg_replace('/\bI\.?\s*G\.?\s*V\b/', 'IGV', $label);

        return trim(preg_replace('/[^A-Z0-9]+/', ' ', $label));
    }

    private function end(string $address): array
    {
        return $this->ends[$address] ?? Coordinate::indexesFromString($address);
    }

    private function after(string $address): string
    {
        return Coordinate::stringFromColumnIndex($this->end($address)[0] + 1).Coordinate::indexesFromString($address)[1];
    }

    private function assign(string $key, string $address, string $prefix = ''): void
    {
        if (isset($this->fields[$key]) || in_array($address, $this->fields, true)) {
            Workbook::invalid("Hay más de una ubicación posible para «{$key}» en {$address}. Revisa las etiquetas de la hoja activa.");
        }
        $this->fields[$key] = $address;
        if ($prefix !== '') {
            $this->prefix[$key] = $prefix;
        }
    }

    private function table(): array
    {
        $rows = [];
        foreach ($this->text as $address => $text) {
            $label = self::normalize($text);
            $name = preg_replace('/ (SIN|CON) IGV$/', '', $label);
            foreach (self::COLUMNS as $key => $aliases) {
                if (in_array($name, $aliases, true)) {
                    $rows[Coordinate::indexesFromString($address)[1]][$key][] = $address;
                }
            }
        }
        $matches = array_filter($rows, fn ($row) => isset($row['descripcion'],$row['cantidad'],$row['precio'],$row['importe']));
        if (count($matches) !== 1) {
            Workbook::invalid('Se necesita una sola tabla con descripción, cantidad, precio unitario e importe en la misma fila.');
        }
        $columns = [];
        $tax = [];
        foreach (reset($matches) as $key => $addresses) {
            if (count($addresses) !== 1) {
                Workbook::invalid("La columna «{$key}» está repetida en la tabla.");
            }
            $columns[$key] = Coordinate::coordinateFromString($addresses[0])[0];
            if (preg_match('/ (CON|SIN) IGV$/', self::normalize($this->text[$addresses[0]]), $m)) {
                $tax[] = $m[1];
            }
        }
        if (count(array_unique($tax)) > 1) {
            Workbook::invalid('El precio y el importe deben usar el mismo criterio de IGV.');
        }

        return [array_key_first($matches), $columns, in_array('CON', $tax, true)];
    }

    private function field(string $label, bool $customer, bool $footer): ?string
    {
        $party = $customer ? 'cliente' : 'empresa';

        return match (true) {
            $footer && in_array($label, ['SUB TOTAL', 'SUBTOTAL', 'VALOR VENTA', 'VALOR DE VENTA', 'BASE IMPONIBLE', 'NETO']) => 'subtotal',
            $footer && preg_match('/^I ?G ?V( \d+)*$/', $label) === 1 => 'igv',
            $footer && in_array($label, ['TOTAL', 'TOTAL A PAGAR', 'TOTAL GENERAL', 'PRECIO TOTAL', 'IMPORTE TOTAL', 'MONTO TOTAL', 'TOTAL INCLUIDO IGV']) => 'total',
            str_contains($label, 'SOLICITUD') => 'solicitud',
            str_contains($label, 'VALIDEZ') || str_contains($label, 'COTIZACION ES VALIDA') || $label === 'VIGENCIA' => 'validez',
            preg_match('/PLAZO.*PAGO|PAGO DEBE REALIZARSE/', $label) === 1 => 'plazo_pago',
            str_contains($label, 'COSTO DE TRANSPORTE') || str_contains($label, 'COSTO DEL TRANSPORTE') => 'transporte',
            str_contains($label, 'PERSONA A CARGO DEL ENVIO') || $label === 'RESPONSABLE DE ENTREGA' => 'responsable',
            in_array($label, ['LUGAR DE ENTREGA', 'DIRECCION DE ENTREGA', 'PUNTO DE ENTREGA']) => 'lugar_entrega',
            in_array($label, ['ENTREGA', 'PLAZO DE ENTREGA', 'TIEMPO DE ENTREGA', 'PLAZO ENTREGA']) => 'entrega',
            in_array($label, ['FORMA DE PAGO', 'CONDICION DE PAGO', 'CONDICIONES DE PAGO', 'METODO DE PAGO', 'PAGO']) => 'pago',
            $label === 'MONEDA' || $label === 'TIPO DE MONEDA' => 'moneda',
            $footer => null,
            preg_match('/^(N|NO|NRO|NUMERO|NUM)( DE)? COTIZACION$|^COTIZACION (N|NO|NRO|NUMERO|NUM)$/', $label) === 1 => 'numero',
            in_array($label, ['FECHA', 'FECHA DE EMISION', 'FECHA DE COTIZACION', 'FECHA EMISION']) => 'fecha',
            in_array($label, ['N GRR', 'N GUIA DE REMISION']) => 'guia',
            in_array($label, ['CLIENTE', 'SENORES', 'RAZON SOCIAL DEL CLIENTE', 'NOMBRE DEL CLIENTE', 'NOMBRE CLIENTE', 'RAZON SOCIAL CLIENTE']) => 'cliente',
            in_array($label, ['EMPRESA', 'EMISOR', 'PROVEEDOR', 'RAZON SOCIAL DEL EMISOR']) => 'empresa',
            in_array($label, ['NOMBRE', 'RAZON SOCIAL', 'NOMBRE RAZON SOCIAL', 'NOMBRE O RAZON SOCIAL', 'NOMBRES Y APELLIDOS']) => $party,
            in_array($label, ['RUC CLIENTE', 'RUC DEL CLIENTE']) => 'ruc_cliente',
            in_array($label, ['RUC EMPRESA', 'RUC EMISOR']) => 'ruc_empresa',
            in_array($label, ['RUC', 'R U C', 'N RUC', 'RUC N', 'N DE RUC', 'RUC DNI', 'DNI RUC', 'DOCUMENTO', 'DNI']) => 'ruc_'.$party,
            in_array($label, ['DIRECCION', 'DOMICILIO', 'DOMICILIO FISCAL', 'DIRECCION FISCAL']) => 'direccion_'.$party,
            in_array($label, ['CORREO', 'CORREO ELECTRONICO', 'EMAIL', 'E MAIL', 'MAIL']) => 'correo_'.$party,
            in_array($label, ['TELEFONO', 'CELULAR', 'TEL', 'TELF', 'TELEFONO CELULAR']) => 'telefono_'.$party,
            default => null,
        };
    }

    public function read(Company $company): array
    {
        [$header,$columns,$gross] = $this->table();
        $first = $header + 1;
        $clientStart = $header;
        $issuer = self::normalize((string) $company->legal_name);
        foreach ($this->text as $address => $value) {
            [$col,$row] = Coordinate::indexesFromString($address);
            if ($row >= $header) {
                continue;
            }
            $label = self::normalize(explode(':', $value, 2)[0]);
            if (preg_match('/^(DATOS (DEL |DE )?CLIENTE|CLIENTE|SENORES|NOMBRE (O )?RAZON SOCIAL|NOMBRE (DEL )?CLIENTE|RAZON SOCIAL (DEL )?CLIENTE)$/', $label)) {
                $clientStart = min($clientStart, $row);
            }
        }
        $lastRow = $header;
        $lastColumn = max(array_map(fn ($col) => $this->end($col.$header)[0], $columns));
        foreach ($this->text as $address => $value) {
            [$col,$row] = Coordinate::indexesFromString($address);
            if ($col <= $lastColumn) {
                $lastRow = max($lastRow, $this->end($address)[1]);
            }
            if ($row === $header || ($row > $header && is_numeric($value))) {
                continue;
            }
            if ($row < $clientStart && $issuer !== '' && self::normalize($value) === $issuer) {
                if (($this->fields['empresa'] ?? null) === $address) {
                    continue;
                }
                $this->assign('empresa', $address);

                continue;
            }
            $parts = explode(':', $value, 2);
            $label = preg_replace('/^\d+ /', '', self::normalize($parts[0]));
            $key = $this->field($label, $row >= $clientStart, $row > $header);
            if (! $key) {
                continue;
            }
            $inline = trim($parts[1] ?? '') !== '';
            $target = $inline ? $address : $this->after($address);
            if (! $inline && isset($this->text[$target])) {
                $next = self::normalize(explode(':', $this->text[$target], 2)[0]);
                if ($this->field($next, $row >= $clientStart, $row > $header) && $next !== 'PROVEEDOR') {
                    Workbook::invalid("El campo «{$key}» en {$address} apunta a otra etiqueta en {$target}. Deja una celda para su valor.");
                }
            }
            if ($key === 'ruc_empresa') {
                $ruc = preg_replace('/\D/', '', $inline ? $parts[1] : ($this->text[$target] ?? ''));
                if ($ruc !== '' && $ruc !== (string) $company->tax_id) {
                    Workbook::invalid('El RUC del emisor no corresponde a la empresa seleccionada.');
                }
            }
            if ($inline && in_array($key, ['telefono_empresa', 'direccion_empresa'], true) && preg_match('/e-?mail|correo/iu', $parts[1])) {
                $key = $key === 'telefono_empresa' ? 'contacto_empresa' : 'datos_empresa';
            }
            if ($key === 'igv' && ! $inline) {
                $this->assign('etiqueta_igv', $address);
            }
            if ($key === 'empresa' && ! $inline && isset($this->fields['empresa']) && $this->fields['empresa'] === $target) {
                continue;
            }
            $this->assign($key, $target, $inline ? trim($parts[0]).': ' : '');
        }
        $missing = array_diff(QuotationTemplate::REQUIRED, array_keys($this->fields));
        if ($missing) {
            Workbook::invalid('No se identificaron estos campos en la hoja activa: '.implode(', ', $missing).'. Revisa sus etiquetas o usa la guía de marcadores.');
        }
        $this->dateParts();
        $limit = min(array_map(fn ($key) => Coordinate::indexesFromString($this->fields[$key])[1], ['subtotal', 'igv', 'total']));
        $capacity = 0;
        for ($row = $first; $row < $limit; $row++) {
            $index = isset($columns['item']) ? ($this->text[$columns['item'].$row] ?? '') : '';
            if ($row > $first && $index === '' && ! $this->sheet->getCell($columns['importe'].$row)->isFormula()
                && ! isset($this->ends[$columns['descripcion'].$row])) {
                break;
            }
            if ($index !== '' && ! is_numeric($index)) {
                break;
            }
            $capacity++;
        }
        if (! $capacity) {
            Workbook::invalid('Falta la fila de productos debajo de los encabezados.');
        }
        foreach ($this->fields as $key => $address) {
            $row = Coordinate::indexesFromString($address)[1];
            if ($row >= $first && $row < $first + $capacity) {
                Workbook::invalid("El campo {$key} invade el detalle de productos.");
            }
        }
        $print = $this->sheet->getPageSetup()->getPrintArea();
        if (preg_match('/^[A-Z]+\d+:[A-Z]+\d+$/', $print)) {
            [[$left,$top],[$right,$bottom]] = Coordinate::rangeBoundaries($print);
            if ($top > $header || $bottom < $limit || $left > $lastColumn || $right < $lastColumn) {
                $left = min(array_map(fn ($c) => Coordinate::columnIndexFromString($c), $columns));
                $print = Coordinate::stringFromColumnIndex($left).'1:'.Coordinate::stringFromColumnIndex($lastColumn).$lastRow;
            }
        }

        return ['mode' => 'labels', 'fields' => $this->fields, 'prefix' => $this->prefix, 'columns' => $columns, 'first' => $first, 'capacity' => $capacity, 'gross' => $gross, 'print' => $print];
    }

    private function dateParts(): void
    {
        $day = $this->fields['fecha'];
        if (isset($this->prefix['fecha'])) {
            return;
        }
        $month = $this->after($day);
        $year = $this->after($month);
        $values = [$this->text[$day] ?? '', $this->text[$month] ?? '', $this->text[$year] ?? ''];
        if (($values[0] === '' && $values[1] === '' && preg_match('/^(19|20)\d{2}$/', $values[2])) || (is_numeric($values[0]) && is_numeric($values[1]) && is_numeric($values[2]) && (int) $values[0] <= 31 && (int) $values[1] <= 12)) {
            unset($this->fields['fecha']);
            $this->assign('dia', $day);
            $this->assign('mes', $month);
            $this->assign(strlen($values[2]) === 4 ? 'anio' : 'anio_corto', $year);
        }
    }
}
