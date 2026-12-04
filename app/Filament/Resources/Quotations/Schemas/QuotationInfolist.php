<?php

namespace App\Filament\Resources\Quotations\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class QuotationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('quotation_number')
                    ->label('N.º cotización'),
                TextEntry::make('issued_at')
                    ->label('Fecha de emisión')
                    ->dateTime('d/m/Y H:i'),
                TextEntry::make('currency')
                    ->label('Moneda')
                    ->badge(),
                TextEntry::make('issuer_name')
                    ->label('Empresa emisora'),
                TextEntry::make('issuer_tax_id')
                    ->label('RUC emisor'),
                TextEntry::make('issuer_fiscal_address')
                    ->label('Domicilio fiscal emisor'),
                TextEntry::make('issuer_email')
                    ->label('Correo emisor'),
                TextEntry::make('issuer_phone')
                    ->label('Teléfono emisor'),
                TextEntry::make('valuation.client_name')
                    ->label('Destinatario'),
                TextEntry::make('valuation.client_tax_id')
                    ->label('RUC / documento'),
                TextEntry::make('valuation.client_fiscal_address')
                    ->label('Domicilio fiscal'),
                TextEntry::make('valuation.client_email')
                    ->label('Correo destinatario'),
                TextEntry::make('valuation.client_phone')
                    ->label('Teléfono destinatario'),
                TextEntry::make('delivery_address')
                    ->label('Lugar de entrega'),
                TextEntry::make('payment_method')
                    ->label('Forma de pago'),
                TextEntry::make('validity_days')
                    ->label('Validez (días)'),
                TextEntry::make('payment_due_days')
                    ->label('Plazo de pago (días)'),
                TextEntry::make('delivery_term')
                    ->label('Plazo de entrega'),
                TextEntry::make('request_number')
                    ->label('N.º de solicitud'),
                TextEntry::make('delivery_responsible')
                    ->label('Responsable de entrega'),
                RepeatableEntry::make('valuation.items')
                    ->label('Detalle de productos')
                    ->table([
                        TableColumn::make('Código'),
                        TableColumn::make('Producto'),
                        TableColumn::make('Cantidad'),
                        TableColumn::make('Unitario PEN'),
                        TableColumn::make('Total PEN'),
                        TableColumn::make('Unitario USD'),
                        TableColumn::make('Total USD'),
                    ])
                    ->schema([
                        TextEntry::make('product_code')->label('Código'),
                        TextEntry::make('product_description')->label('Producto'),
                        TextEntry::make('quantity')->label('Cantidad'),
                        TextEntry::make('unit_price_pen')->label('Unitario PEN'),
                        TextEntry::make('line_total_pen')->label('Total PEN'),
                        TextEntry::make('unit_price_usd')->label('Unitario USD'),
                        TextEntry::make('line_total_usd')->label('Total USD'),
                    ]),
                TextEntry::make('valuation.subtotal_pen')->label('Subtotal PEN'),
                TextEntry::make('valuation.tax_pen')->label('IGV PEN'),
                TextEntry::make('valuation.total_pen')->label('Total PEN'),
                TextEntry::make('valuation.subtotal_usd')->label('Subtotal USD'),
                TextEntry::make('valuation.tax_usd')->label('IGV USD'),
                TextEntry::make('valuation.total_usd')->label('Total USD'),
            ]);
    }
}
