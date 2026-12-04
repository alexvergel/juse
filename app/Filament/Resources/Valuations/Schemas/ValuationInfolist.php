<?php

namespace App\Filament\Resources\Valuations\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ValuationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('company.legal_name')
                    ->label('Empresa'),
                TextEntry::make('client_name')
                    ->label('Destinatario'),
                TextEntry::make('client_tax_id')
                    ->label('RUC / documento'),
                TextEntry::make('client_fiscal_address')
                    ->label('Domicilio fiscal'),
                TextEntry::make('client_delivery_address')
                    ->label('Lugar de entrega'),
                TextEntry::make('client_email')
                    ->label('Correo'),
                TextEntry::make('client_phone')
                    ->label('Teléfono'),
                TextEntry::make('valued_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i'),
                TextEntry::make('creator.name')
                    ->label('Registrado por'),
                TextEntry::make('exchange_rate')
                    ->label('Tipo de cambio PEN/USD'),
                TextEntry::make('tax_rate')
                    ->label('IGV (%)'),
                RepeatableEntry::make('items')
                    ->label('Detalle de productos')
                    ->table([
                        TableColumn::make('Código'),
                        TableColumn::make('Producto'),
                        TableColumn::make('Cantidad'),
                        TableColumn::make('Precio unitario PEN'),
                        TableColumn::make('Unitario sin IGV'),
                        TableColumn::make('Total PEN'),
                        TableColumn::make('Total USD'),
                        TableColumn::make('Peso (kg)'),
                    ])
                    ->schema([
                        TextEntry::make('product_code')
                            ->label('Código'),
                        TextEntry::make('product_description')
                            ->label('Producto'),
                        TextEntry::make('quantity')
                            ->label('Cantidad'),
                        TextEntry::make('unit_price_pen')
                            ->label('Precio unitario PEN'),
                        TextEntry::make('unit_net_pen')
                            ->label('Unitario sin IGV'),
                        TextEntry::make('line_total_pen')
                            ->label('Total PEN'),
                        TextEntry::make('line_total_usd')
                            ->label('Total USD'),
                        TextEntry::make('total_weight')
                            ->label('Peso (kg)'),
                    ]),
                TextEntry::make('subtotal_pen')->label('Subtotal PEN'),
                TextEntry::make('tax_pen')->label('IGV PEN'),
                TextEntry::make('total_pen')->label('Total PEN'),
                TextEntry::make('subtotal_usd')->label('Subtotal USD'),
                TextEntry::make('tax_usd')->label('IGV USD'),
                TextEntry::make('total_usd')->label('Total USD'),
                TextEntry::make('total_weight')->label('Peso total (kg)'),
            ]);
    }
}
