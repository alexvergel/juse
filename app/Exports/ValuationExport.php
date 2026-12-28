<?php

namespace App\Exports;

use App\Models\Valuation;
use App\Support\Pen;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class ValuationExport implements FromArray, WithColumnFormatting, WithStrictNullComparison
{
    public function __construct(private readonly Valuation $valuation) {}

    public function columnFormats(): array
    {
        $firstItem = 11;
        $lastItem = $firstItem + $this->valuation->items->count() - 1;
        $subtotal = $lastItem + 1;
        $total = $subtotal + 2;

        $formats = [
            'B8:B8' => '0.000',
            "B{$subtotal}:B{$total}" => Pen::EXCEL_FORMAT,
        ];
        if ($lastItem >= $firstItem) {
            $formats["D{$firstItem}:F{$lastItem}"] = Pen::EXCEL_FORMAT;
        }

        return $formats;
    }

    public function array(): array
    {
        return [
            ['VALORIZACIÓN', $this->valuation->getKey()],
            ['Fecha', $this->valuation->valued_at->format('d/m/Y H:i')],
            ['Empresa', $this->valuation->company->legal_name],
            ['Destinatario', $this->valuation->client_name],
            ['RUC / documento', $this->valuation->client_tax_id],
            ['Domicilio fiscal', $this->valuation->client_fiscal_address],
            ['Lugar de entrega', $this->valuation->client_delivery_address],
            ['Tipo de cambio PEN/USD', (float) $this->valuation->exchange_rate],
            ['IGV (%)', (float) $this->valuation->tax_rate],
            ['Código', 'Descripción', 'Cantidad', 'Precio unitario PEN', 'Unitario neto PEN', 'Importe PEN', 'Precio unitario USD', 'Importe USD', 'Peso total (kg)'],
            ...$this->valuation->items->map(fn ($item): array => [
                $item->product_code,
                $item->product_description,
                (float) $item->quantity,
                (float) $item->unit_price_pen,
                (float) $item->unit_net_pen,
                (float) $item->line_total_pen,
                (float) $item->unit_price_usd,
                (float) $item->line_total_usd,
                (float) $item->total_weight,
            ])->all(),
            ['Subtotal PEN', (float) $this->valuation->subtotal_pen],
            ['IGV PEN', (float) $this->valuation->tax_pen],
            ['Total PEN', (float) $this->valuation->total_pen],
            ['Subtotal USD', (float) $this->valuation->subtotal_usd],
            ['IGV USD', (float) $this->valuation->tax_usd],
            ['Total USD', (float) $this->valuation->total_usd],
            ['Peso total (kg)', (float) $this->valuation->total_weight],
        ];
    }
}
