<?php

namespace App\Filament\Resources\Quotations\Tables;

use App\Filament\Resources\CommercialFilters;
use App\Models\Quotation;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                TextColumn::make('status')
                    ->label('Estado')->badge()
                    ->state(fn (Quotation $record) => $record->commercialStatus())
                    ->formatStateUsing(fn (string $state) => Quotation::STATES[$state])
                    ->color(fn (string $state) => match ($state) {
                        'approved' => 'success',
                        'expired', 'rejected' => 'danger',
                        'negotiating' => 'warning',
                        'issued' => 'info',
                        'sent' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('expires_on')->label('Vence')->date('d/m/Y')->placeholder('—')->sortable(),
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
            ->filters([
                ...CommercialFilters::make(Quotation::class, 'issued_at'),
                SelectFilter::make('status')->label('Estado')->options(Quotation::STATES)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->withStatus($data['value']) : $query),
                SelectFilter::make('currency')->label('Moneda')->options(['PEN' => 'Soles (PEN)', 'USD' => 'Dólares (USD)']),
            ])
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
