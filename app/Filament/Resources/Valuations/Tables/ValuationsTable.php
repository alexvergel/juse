<?php

namespace App\Filament\Resources\Valuations\Tables;

use App\Filament\Resources\CommercialFilters;
use App\Models\Valuation;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ValuationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('N.º')
                    ->formatStateUsing(fn (int|string $state): string => '#'.$state)
                    ->weight(FontWeight::SemiBold)
                    ->extraAttributes(['class' => 'cz-cell-code'])
                    ->sortable(),
                TextColumn::make('valued_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y')
                    ->description(fn (Valuation $record): string => $record->valued_at?->format('H:i') ?? '')
                    ->sortable(),
                TextColumn::make('client_name')
                    ->label('Cliente')
                    ->description(fn (Valuation $record): ?string => filled($record->client_tax_id)
                        ? 'RUC / doc. '.$record->client_tax_id
                        : null)
                    ->weight(FontWeight::Medium)
                    ->wrap()
                    ->searchable(['client_name', 'client_tax_id'])
                    ->sortable(),
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->color('gray')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('creator.name')
                    ->label('Registrado por')
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('total_weight')
                    ->label('Peso total')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' kg')
                    ->color('gray')
                    ->alignment(Alignment::End)
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('total_usd')
                    ->label('Total USD')
                    ->numeric(decimalPlaces: 2)
                    ->prefix('$ ')
                    ->color('gray')
                    ->alignment(Alignment::End)
                    ->sortable(),
                TextColumn::make('total_pen')
                    ->label('Total PEN')
                    ->numeric(decimalPlaces: 2)
                    ->prefix('S/ ')
                    ->weight(FontWeight::SemiBold)
                    ->alignment(Alignment::End)
                    ->sortable(),
            ])
            ->stackedOnMobile()
            ->filters(CommercialFilters::make(Valuation::class, 'valued_at'))
            ->recordActions([
                ViewAction::make()
                    ->label('Abrir'),
            ])
            ->defaultSort('valued_at', 'desc')
            ->striped()
            ->searchPlaceholder('Buscar por cliente, RUC o empresa')
            ->emptyStateHeading('Aún no hay valorizaciones')
            ->emptyStateDescription('Cuando registres una valorización aparecerá aquí para revisarla o convertirla en cotización.')
            ->emptyStateIcon(Heroicon::OutlinedCalculator);
    }
}
