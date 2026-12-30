<?php

namespace App\Filament\Resources\CompanyClients\Tables;

use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\CompanyClient;
use App\Models\Quotation;
use App\Models\Valuation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompanyClientsTable
{
    public static function configure(Table $table, bool $readOnly = false): Table
    {
        $table
            ->defaultSort(fn ($query) => $query->newestRegistrations())
            ->defaultSortOptionLabel('Más recientes primero')
            ->columns([
                Stack::make([
                    Stack::make([
                        Split::make([
                            TextColumn::make('masterClient.client_code')
                                ->label('ID')
                                ->placeholder('Sin ID')
                                ->badge()
                                ->color('gray')
                                ->extraAttributes(['class' => 'client-card__code'])
                                ->grow(false),
                            TextColumn::make('status')
                                ->label('Estado')
                                ->formatStateUsing(fn (?string $state): string => CompanyClient::statusLabel($state))
                                ->badge()
                                ->color(fn (?string $state): string => CompanyClient::statusColor($state))
                                ->grow(false),
                        ])->extraAttributes(['class' => 'client-card__identity']),
                        TextColumn::make('masterClient.legal_name')
                            ->label('Razón social')
                            ->placeholder('Cliente sin asignar')
                            ->weight(FontWeight::SemiBold)
                            ->searchable()
                            ->sortable()
                            ->wrap()
                            ->extraAttributes(['class' => 'client-card__name']),
                        TextColumn::make('company.legal_name')
                            ->label('Empresa')
                            ->icon(Heroicon::OutlinedBuildingOffice)
                            ->placeholder('Sin empresa')
                            ->searchable()
                            ->wrap()
                            ->extraAttributes(['class' => 'client-card__company']),
                        Split::make([
                            TextColumn::make('masterClient.tax_id')
                                ->label('RUC')
                                ->formatStateUsing(fn (?string $state): string => filled($state) ? 'RUC '.$state : 'RUC no registrado')
                                ->icon(Heroicon::OutlinedIdentification)
                                ->searchable()
                                ->grow(false),
                            TextColumn::make('masterClient.phone')
                                ->label('Celular')
                                ->icon(Heroicon::OutlinedPhone)
                                ->placeholder('Sin celular')
                                ->searchable()
                                ->extraAttributes(['class' => 'client-card__phone'])
                                ->grow(false),
                        ])->extraAttributes(['class' => 'client-card__contact']),
                        TextColumn::make('masterClient.email')
                            ->label('Correo')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->placeholder('Sin correo')
                            ->searchable()
                            ->wrap()
                            ->tooltip(fn (?string $state): ?string => $state)
                            ->extraAttributes(['class' => 'client-card__email']),
                        TextColumn::make('requester_area')
                            ->label('Solicitante / área')
                            ->placeholder('Sin solicitante o área')
                            ->limit(48)
                            ->tooltip(fn (?string $state): ?string => $state)
                            ->extraAttributes(['class' => 'client-card__requester']),
                    ])
                        ->space(2)
                        ->extraAttributes(['class' => 'client-card__details']),
                ])->extraAttributes(['class' => 'client-card__layout']),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(CompanyClient::statusOptions()),
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 4,
            ])
            ->recordClasses('client-card')
            ->emptyStateHeading('No hay clientes asignados')
            ->emptyStateDescription('Asigna un cliente a una empresa para mostrarlo aquí.');

        if (! $readOnly) {
            $table->recordActions([
                ViewAction::make()
                    ->label('Ver más')
                    ->url(fn (CompanyClient $record): string => CompanyClientResource::getUrl('view', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
        } else {
            $table->recordActions([
                Action::make('commercialSummary')
                    ->label('Actividad')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->color('gray')
                    ->modalHeading(fn (CompanyClient $record): string => $record->masterClient?->legal_name ?? 'Actividad del cliente')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->schema([
                        TextEntry::make('last_valuation')
                            ->label('Última valorización')
                            ->state(function (CompanyClient $record): string {
                                $user = Filament::auth()->user();
                                $valuation = Valuation::query()
                                    ->visibleTo($user)
                                    ->where('company_id', $record->company_id)
                                    ->where('company_client_id', $record->id)
                                    ->latest('valued_at')
                                    ->first();

                                if (! $valuation) {
                                    return 'Sin valorizaciones registradas';
                                }

                                return sprintf(
                                    'V-%s · %s · S/ %s',
                                    str_pad((string) $valuation->id, 4, '0', STR_PAD_LEFT),
                                    $valuation->valued_at?->format('d/m/Y') ?? '—',
                                    number_format((float) $valuation->total_pen, 2, '.', ','),
                                );
                            }),
                        TextEntry::make('last_quotation')
                            ->label('Última cotización')
                            ->state(function (CompanyClient $record): string {
                                $user = Filament::auth()->user();
                                $quotation = Quotation::query()
                                    ->visibleTo($user)
                                    ->whereHas('valuation', fn ($query) => $query->where('company_client_id', $record->id))
                                    ->latest('issued_at')
                                    ->first();

                                if (! $quotation) {
                                    return 'Sin cotizaciones emitidas';
                                }

                                return sprintf(
                                    '%s · %s · %s',
                                    $quotation->quotation_number,
                                    $quotation->issued_at?->format('d/m/Y') ?? '—',
                                    Quotation::STATES[$quotation->commercialStatus()] ?? $quotation->status,
                                );
                            }),
                        TextEntry::make('pending_quotations')
                            ->label('Cotizaciones abiertas')
                            ->state(function (CompanyClient $record): int {
                                $user = Filament::auth()->user();

                                return Quotation::query()
                                    ->visibleTo($user)
                                    ->whereIn('status', Quotation::OPEN)
                                    ->whereHas('valuation', fn ($query) => $query->where('company_client_id', $record->id))
                                    ->count();
                            }),
                    ]),
                Action::make('createValuation')
                    ->label('Valorizar')
                    ->icon(Heroicon::OutlinedCalculator)
                    ->color('primary')
                    ->visible(fn (CompanyClient $record): bool => Filament::auth()->user()?->hasCompanyPermission($record->company, 'valuations.create') ?? false)
                    ->url(fn (CompanyClient $record): string => ValuationResource::getUrl('create', [
                        'empresa' => $record->company_id,
                        'cliente' => $record->id,
                    ])),
            ]);
        }

        return $table;
    }
}
