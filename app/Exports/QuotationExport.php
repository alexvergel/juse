<?php

namespace App\Exports;

use App\Models\Quotation;
use Maatwebsite\Excel\Concerns\FromArray;

class QuotationExport implements FromArray
{
    public function __construct(private readonly Quotation $quotation) {}

    public function array(): array
    {
        $valuation = $this->quotation->valuation;
        $isPen = $this->quotation->currency === 'PEN';
        $items = $valuation->items->map(fn ($item): array => [
            $item->product_code,
            $item->product_description,
            (float) $item->quantity,
            (float) ($isPen ? $item->unit_price_pen : $item->unit_price_usd),
            (float) ($isPen ? $item->line_total_pen : $item->line_total_usd),
        ])->all();

        return [
            ['COTIZACIÓN', $this->quotation->quotation_number],
            ['Fecha de emisión', $this->quotation->issued_at->format('d/m/Y H:i')],
            ['Moneda', $this->quotation->currency],
            ['Emisor', $this->quotation->issuer_name],
            ['RUC emisor', $this->quotation->issuer_tax_id],
            ['Domicilio fiscal emisor', $this->quotation->issuer_fiscal_address],
            ['Correo emisor', $this->quotation->issuer_email],
            ['Teléfono emisor', $this->quotation->issuer_phone],
            ['Destinatario', $valuation->client_name],
            ['RUC / documento', $valuation->client_tax_id],
            ['Domicilio fiscal', $valuation->client_fiscal_address],
            ['Correo destinatario', $valuation->client_email],
            ['Teléfono destinatario', $valuation->client_phone],
            ['Lugar de entrega', $this->quotation->delivery_address],
            ['Forma de pago', $this->quotation->payment_method],
            ['Validez (días)', $this->quotation->validity_days],
            ['Plazo de pago (días)', $this->quotation->payment_due_days],
            ['Plazo de entrega', $this->quotation->delivery_term],
            ['N.º de solicitud', $this->quotation->request_number],
            ['Responsable de entrega', $this->quotation->delivery_responsible],
            [],
            ['Código', 'Descripción', 'Cantidad', 'Precio unitario con IGV', 'Importe total'],
            ...$items,
            [],
            ['Subtotal', (float) ($isPen ? $valuation->subtotal_pen : $valuation->subtotal_usd)],
            ['IGV', (float) ($isPen ? $valuation->tax_pen : $valuation->tax_usd)],
            ['Total', (float) ($isPen ? $valuation->total_pen : $valuation->total_usd)],
        ];
    }
}
