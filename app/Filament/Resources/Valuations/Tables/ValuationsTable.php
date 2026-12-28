<?php

namespace App\Filament\Resources\Valuations\Tables;

use App\Filament\Resources\CommercialFilters;
use App\Models\Valuation;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ValuationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['quotations', 'productUnlocks']))
            ->columns([
                TextColumn::make('id')
                    ->label('N.º')
                    ->formatStateUsing(fn (int|string $state): string => 'V-'.str_pad((string) $state, 4, '0', STR_PAD_LEFT))
                    ->weight(FontWeight::SemiBold)
                    ->extraAttributes(['class' => 'cz-cell-code'])
                    ->searchable()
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
                    ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                    ->prefix('$ ')
                    ->color('gray')
                    ->alignment(Alignment::End)
                    ->sortable(),
                TextColumn::make('total_pen')
                    ->label('Total PEN')
                    ->numeric(decimalPlaces: 2, decimalSeparator: '.', thousandsSeparator: ',')
                    ->prefix('S/ ')
                    ->weight(FontWeight::SemiBold)
                    ->alignment(Alignment::End)
                    ->sortable(),
                TextColumn::make('commercial_status')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (Valuation $record): string => ($record->quotations_count ?? 0) > 0 ? 'Cotizada' : 'Sin cotizar')
                    ->color(fn (string $state): string => $state === 'Cotizada' ? 'success' : 'warning'),
                TextColumn::make('product_unlocks_count')
                    ->label('Desbloqueos')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state === 1 ? '1 desbloqueo' : "{$state} desbloqueos")
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->stackedOnMobile()
            ->filters([
                ...CommercialFilters::make(Valuation::class, 'valued_at'),
                SelectFilter::make('quick_period')
                    ->label('Rango rápido')
                    ->options([
                        'today' => 'Hoy',
                        'week' => 'Esta semana',
                        'month' => 'Este mes',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'today' => $query->whereDate('valuations.valued_at', today()),
                        'week' => $query->whereBetween('valuations.valued_at', [now()->startOfWeek(), now()->endOfWeek()]),
                        'month' => $query->whereBetween('valuations.valued_at', [now()->startOfMonth(), now()->endOfMonth()]),
                        default => $query,
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Abrir'),
            ])
            ->defaultSort('valued_at', 'desc')
            ->striped()
            ->searchPlaceholder('Buscar cliente, RUC o N.º...')
            ->emptyStateHeading('Aún no hay valorizaciones')
            ->emptyStateDescription('Cuando registres una valorización aparecerá aquí para revisarla o convertirla en cotización.')
            ->emptyStateIcon(Heroicon::OutlinedCalculator);
    }
}
