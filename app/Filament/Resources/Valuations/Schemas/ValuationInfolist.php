<?php

namespace App\Filament\Resources\Valuations\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

class ValuationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->extraAttributes(['class' => 'cz-doc-head'])
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 2, 'md' => 4])->schema([
                            TextEntry::make('client_name')
                                ->label('Cliente')
                                ->size(TextSize::Large)
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('company.legal_name')
                                ->label('Empresa'),
                            TextEntry::make('valued_at')
                                ->label('Fecha')
                                ->dateTime('d/m/Y H:i'),
                            TextEntry::make('creator.name')
                                ->label('Registrado por'),
                        ]),
                    ]),
                Grid::make(['default' => 1, 'xl' => 3])
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'cz-doc'])
                    ->schema([
                        Group::make([
                            Section::make('Detalle de productos')
                                ->icon('heroicon-o-cube')
                                ->schema([
                                    RepeatableEntry::make('items')
                                        ->hiddenLabel()
                                        ->label('Detalle de productos')
                                        ->table([
                                            TableColumn::make('Código'),
                                            TableColumn::make('Producto'),
                                            TableColumn::make('Cantidad')->alignment(Alignment::End),
                                            TableColumn::make('Precio unitario PEN')->alignment(Alignment::End),
                                            TableColumn::make('Unitario sin IGV')->alignment(Alignment::End),
                                            TableColumn::make('Total PEN')->alignment(Alignment::End),
                                            TableColumn::make('Total USD')->alignment(Alignment::End),
                                            TableColumn::make('Peso (kg)')->alignment(Alignment::End),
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
                                ]),
                        ])
                            ->columnSpan(['default' => 1, 'xl' => 2]),
                        Group::make([
                            Section::make('Totales')
                                ->icon('heroicon-o-calculator')
                                ->extraAttributes(['class' => 'cz-doc-totals'])
                                ->schema([
                                    TextEntry::make('total_pen')
                                        ->label('Total PEN')
                                        ->prefix('S/ ')
                                        ->size(TextSize::Large)
                                        ->weight(FontWeight::SemiBold)
                                        ->extraEntryWrapperAttributes(['class' => 'cz-total-main']),
                                    TextEntry::make('subtotal_pen')
                                        ->label('Subtotal PEN')
                                        ->prefix('S/ ')
                                        ->inlineLabel(),
                                    TextEntry::make('tax_pen')
                                        ->label('IGV PEN')
                                        ->prefix('S/ ')
                                        ->inlineLabel(),
                                    TextEntry::make('total_usd')
                                        ->label('Total USD')
                                        ->prefix('$ ')
                                        ->size(TextSize::Large)
                                        ->weight(FontWeight::SemiBold)
                                        ->extraEntryWrapperAttributes(['class' => 'cz-total-main cz-total-main--secondary']),
                                    TextEntry::make('subtotal_usd')
                                        ->label('Subtotal USD')
                                        ->prefix('$ ')
                                        ->inlineLabel(),
                                    TextEntry::make('tax_usd')
                                        ->label('IGV USD')
                                        ->prefix('$ ')
                                        ->inlineLabel(),
                                    TextEntry::make('total_weight')
                                        ->label('Peso total (kg)')
                                        ->inlineLabel(),
                                ]),
                            Section::make('Datos del cliente')
                                ->icon('heroicon-o-user-circle')
                                ->schema([
                                    TextEntry::make('client_tax_id')
                                        ->label('RUC / documento')
                                        ->placeholder('—'),
                                    TextEntry::make('client_fiscal_address')
                                        ->label('Domicilio fiscal')
                                        ->placeholder('—'),
                                    TextEntry::make('client_delivery_address')
                                        ->label('Lugar de entrega')
                                        ->placeholder('—'),
                                    TextEntry::make('client_email')
                                        ->label('Correo')
                                        ->placeholder('—'),
                                    TextEntry::make('client_phone')
                                        ->label('Teléfono')
                                        ->placeholder('—'),
                                ]),
                            Section::make('Parámetros de cálculo')
                                ->icon('heroicon-o-adjustments-horizontal')
                                ->collapsible()
                                ->schema([
                                    TextEntry::make('exchange_rate')
                                        ->label('Tipo de cambio PEN/USD')
                                        ->inlineLabel(),
                                    TextEntry::make('tax_rate')
                                        ->label('IGV (%)')
                                        ->inlineLabel(),
                                ]),
                        ])
                            ->extraAttributes(['class' => 'cz-doc__aside'])
                            ->columnSpan(['default' => 1, 'xl' => 1]),
                    ]),
            ]);
    }
}
