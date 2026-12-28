<?php

namespace App\Filament\Resources\Quotations\Schemas;

use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Quotation;
use App\Support\Pen;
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

class QuotationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Versiones y seguimiento')->collapsed()->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('versions')->hiddenLabel()
                            ->state(fn (Quotation $record) => $record->series()->get())
                            ->schema([
                                TextEntry::make('quotation_number')->label('Cotización')
                                    ->url(fn (Quotation $record) => QuotationResource::getUrl('view', ['record' => $record])),
                                TextEntry::make('version')->label('Versión'),
                                TextEntry::make('status')->label('Estado')->state(fn (Quotation $record) => Quotation::STATES[$record->commercialStatus()]),
                            ])->columns(3),
                        RepeatableEntry::make('events')->label('Movimientos de esta versión')
                            ->schema([
                                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                                TextEntry::make('user.name')->label('Responsable'),
                                TextEntry::make('status')->label('Estado')->formatStateUsing(fn ($state) => Quotation::STATES[$state]),
                                TextEntry::make('note')->label('Nota')->placeholder('—'),
                            ])->columns(4),
                    ]),
                Section::make()
                    ->extraAttributes(['class' => 'cz-doc-head'])
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 2, 'md' => 4])->schema([
                            TextEntry::make('quotation_number')
                                ->label('N.º cotización')
                                ->size(TextSize::Large)
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('issued_at')
                                ->label('Fecha de emisión')
                                ->date('d/m/Y'),
                            TextEntry::make('created_at')
                                ->label('Registro en el sistema')
                                ->dateTime('d/m/Y H:i'),
                            TextEntry::make('status')->label('Estado')->badge()
                                ->state(fn (Quotation $record) => $record->commercialStatus())
                                ->formatStateUsing(fn (string $state) => Quotation::STATES[$state] ?? $state)
                                ->color(fn (string $state): string => match ($state) {
                                    'approved' => 'success',
                                    'expired', 'rejected' => 'danger',
                                    'negotiating' => 'warning',
                                    'issued' => 'info',
                                    'sent' => 'primary',
                                    default => 'gray',
                                }),
                            TextEntry::make('valuation_id')
                                ->label('Valorización')
                                ->formatStateUsing(fn (int|string $state): string => 'V-'.str_pad((string) $state, 4, '0', STR_PAD_LEFT))
                                ->url(fn (Quotation $record): string => ValuationResource::getUrl('view', ['record' => $record->valuation_id])),
                            TextEntry::make('version')->label('Versión'),
                            TextEntry::make('expires_on')->label('Vencimiento')->date('d/m/Y')->placeholder('—'),
                            TextEntry::make('currency')
                                ->label('Moneda')
                                ->badge(),
                            TextEntry::make('valuation.client_name')
                                ->label('Cliente'),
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
                                    RepeatableEntry::make('valuation.items')
                                        ->hiddenLabel()
                                        ->label('Detalle de productos')
                                        ->table([
                                            TableColumn::make('Código'),
                                            TableColumn::make('Producto'),
                                            TableColumn::make('Cantidad')->alignment(Alignment::End),
                                            TableColumn::make('Unitario PEN')->alignment(Alignment::End),
                                            TableColumn::make('Total PEN')->alignment(Alignment::End),
                                            TableColumn::make('Unitario USD')->alignment(Alignment::End),
                                            TableColumn::make('Total USD')->alignment(Alignment::End),
                                        ])
                                        ->schema([
                                            TextEntry::make('product_code')->label('Código'),
                                            TextEntry::make('product_description')->label('Producto'),
                                            TextEntry::make('quantity')
                                                ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 4, '.', ''), '0'), '.') ?: '0')
                                                ->label('Cantidad'),
                                            TextEntry::make('unit_price_pen')->formatStateUsing(Pen::format(...))->label('Unitario PEN'),
                                            TextEntry::make('line_total_pen')->formatStateUsing(Pen::format(...))->label('Total PEN'),
                                            TextEntry::make('unit_price_usd')->label('Unitario USD'),
                                            TextEntry::make('line_total_usd')->label('Total USD'),
                                        ]),
                                ]),
                            Section::make('Condiciones comerciales')
                                ->icon('heroicon-o-clipboard-document-check')
                                ->schema([
                                    Grid::make(['default' => 1, 'sm' => 2, '2xl' => 3])->schema([
                                        TextEntry::make('payment_method')
                                            ->label('Forma de pago')
                                            ->placeholder('—'),
                                        TextEntry::make('payment_due_days')
                                            ->label('Plazo de pago (días)')
                                            ->placeholder('—'),
                                        TextEntry::make('validity_days')
                                            ->label('Validez (días)')
                                            ->placeholder('—'),
                                        TextEntry::make('delivery_term')
                                            ->label('Plazo de entrega')
                                            ->placeholder('—'),
                                        TextEntry::make('delivery_address')
                                            ->label('Lugar de entrega')
                                            ->placeholder('—'),
                                        TextEntry::make('delivery_responsible')
                                            ->label('Responsable de entrega')
                                            ->placeholder('—'),
                                        TextEntry::make('request_number')
                                            ->label('N.º de solicitud')
                                            ->placeholder('—'),
                                    ]),
                                ]),
                        ])
                            ->columnSpan(['default' => 1, 'xl' => 2]),
                        Group::make([
                            Section::make('Totales')
                                ->icon('heroicon-o-calculator')
                                ->extraAttributes(['class' => 'cz-doc-totals'])
                                ->schema([
                                    TextEntry::make('valuation.total_pen')->formatStateUsing(Pen::format(...))
                                        ->label('Total PEN')
                                        ->prefix('S/ ')
                                        ->size(TextSize::Large)
                                        ->weight(FontWeight::SemiBold)
                                        ->extraEntryWrapperAttributes(['class' => 'cz-total-main']),
                                    TextEntry::make('valuation.subtotal_pen')->formatStateUsing(Pen::format(...))
                                        ->label('Subtotal PEN')
                                        ->prefix('S/ ')
                                        ->inlineLabel(),
                                    TextEntry::make('valuation.tax_pen')->formatStateUsing(Pen::format(...))
                                        ->label('IGV PEN')
                                        ->prefix('S/ ')
                                        ->inlineLabel(),
                                    TextEntry::make('valuation.total_usd')
                                        ->label('Total USD')
                                        ->prefix('$ ')
                                        ->size(TextSize::Large)
                                        ->weight(FontWeight::SemiBold)
                                        ->extraEntryWrapperAttributes(['class' => 'cz-total-main cz-total-main--secondary']),
                                    TextEntry::make('valuation.subtotal_usd')
                                        ->label('Subtotal USD')
                                        ->prefix('$ ')
                                        ->inlineLabel(),
                                    TextEntry::make('valuation.tax_usd')
                                        ->label('IGV USD')
                                        ->prefix('$ ')
                                        ->inlineLabel(),
                                ]),
                            Section::make('Cliente')
                                ->icon('heroicon-o-user-circle')
                                ->schema([
                                    TextEntry::make('valuation.client_name')
                                        ->label('Cliente')
                                        ->weight(FontWeight::SemiBold),
                                    TextEntry::make('valuation.client_tax_id')
                                        ->label('RUC / documento')
                                        ->placeholder('—'),
                                    TextEntry::make('valuation.client_fiscal_address')
                                        ->label('Domicilio fiscal')
                                        ->placeholder('—'),
                                    TextEntry::make('valuation.client_email')
                                        ->label('Correo del cliente')
                                        ->placeholder('—'),
                                    TextEntry::make('valuation.client_phone')
                                        ->label('Teléfono del cliente')
                                        ->placeholder('—'),
                                ]),
                            Section::make('Empresa emisora')
                                ->icon('heroicon-o-building-office-2')
                                ->collapsible()
                                ->schema([
                                    TextEntry::make('issuer_name')
                                        ->label('Empresa emisora')
                                        ->weight(FontWeight::SemiBold),
                                    TextEntry::make('issuer_tax_id')
                                        ->label('RUC emisor')
                                        ->placeholder('—'),
                                    TextEntry::make('issuer_fiscal_address')
                                        ->label('Domicilio fiscal emisor')
                                        ->placeholder('—'),
                                    TextEntry::make('issuer_email')
                                        ->label('Correo emisor')
                                        ->placeholder('—'),
                                    TextEntry::make('issuer_phone')
                                        ->label('Teléfono emisor')
                                        ->placeholder('—'),
                                ]),
                        ])
                            ->extraAttributes(['class' => 'cz-doc__aside'])
                            ->columnSpan(['default' => 1, 'xl' => 1]),
                    ]),
            ]);
    }
}
