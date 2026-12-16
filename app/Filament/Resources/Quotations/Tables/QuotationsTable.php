<?php

namespace App\Filament\Resources\Quotations\Tables;

use App\Models\Quotation;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuotationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('quotation_number')
                    ->label('N.º cotización')
                    ->weight(FontWeight::SemiBold)
                    ->extraAttributes(['class' => 'cz-cell-code'])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('issued_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y')
                    ->description(fn (Quotation $record): string => $record->issued_at?->format('H:i') ?? '')
                    ->sortable(),
                TextColumn::make('valuation.client_name')
                    ->label('Cliente')
                    ->weight(FontWeight::Medium)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->color('gray')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('currency')
                    ->label('Moneda')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'PEN' ? 'success' : 'info'),
                TextColumn::make('total')
                    ->label('Total cotizado')
                    ->alignment(Alignment::End)
                    ->weight(FontWeight::SemiBold)
                    ->state(function (Quotation $record): string {
                        $total = $record->currency === 'PEN'
                            ? $record->valuation->total_pen
                            : $record->valuation->total_usd;

                        return number_format((float) $total, 2, '.', ',').' '.$record->currency;
                    }),
            ])
            ->stackedOnMobile()
            ->filters([])
            ->recordActions([
                ViewAction::make()
                    ->label('Abrir'),
            ])
            ->toolbarActions([])
            ->defaultSort('issued_at', 'desc')
            ->striped()
            ->searchPlaceholder('Buscar por n.º, cliente o empresa')
            ->emptyStateHeading('Aún no hay cotizaciones')
            ->emptyStateDescription('Se crean desde una valorización con el botón «Crear cotización».')
            ->emptyStateIcon(Heroicon::OutlinedDocumentText);
    }
}
