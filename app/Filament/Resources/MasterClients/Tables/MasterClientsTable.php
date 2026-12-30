<?php

namespace App\Filament\Resources\MasterClients\Tables;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Models\MasterClient;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MasterClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->newestRegistrations())
            ->defaultSortOptionLabel('Más recientes primero')
            ->columns([
                Stack::make([
                    ImageColumn::make('logo_path')
                        ->label('Logotipo')
                        ->disk('public')
                        ->defaultImageUrl(asset('images/client-placeholder.svg'))
                        ->alt(fn (?string $state): string => filled($state) ? 'Logotipo del cliente' : 'Cliente sin logotipo')
                        ->imageHeight('4.75rem')
                        ->imageWidth('4.75rem')
                        ->extraImgAttributes([
                            'class' => 'master-client-card__image',
                            'loading' => 'lazy',
                        ])
                        ->extraAttributes(['class' => 'master-client-card__logo']),
                    Stack::make([
                        TextColumn::make('legal_name')
                            ->label('Razón social')
                            ->weight(FontWeight::SemiBold)
                            ->searchable()
                            ->sortable()
                            ->wrap()
                            ->extraAttributes(['class' => 'master-client-card__name']),
                        Split::make([
                            TextColumn::make('client_code')
                                ->label('ID')
                                ->badge()
                                ->color('gray')
                                ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('id', $direction))
                                ->extraAttributes(['class' => 'master-client-card__code'])
                                ->grow(false),
                            TextColumn::make('status')
                                ->label('Estado')
                                ->formatStateUsing(fn (?string $state): string => MasterClient::statusLabel($state))
                                ->badge()
                                ->color(fn (?string $state): string => MasterClient::statusColor($state))
                                ->sortable()
                                ->grow(false),
                        ])->extraAttributes(['class' => 'master-client-card__identity']),
                        TextColumn::make('tax_id')
                            ->label('RUC')
                            ->formatStateUsing(fn (?string $state): string => filled($state) ? 'RUC '.$state : 'RUC no registrado')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->searchable()
                            ->extraAttributes(['class' => 'master-client-card__ruc']),
                    ])
                        ->space(1)
                        ->extraAttributes(['class' => 'master-client-card__details']),
                ])
                    ->extraAttributes(['class' => 'master-client-card__layout']),
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 5,
                '2xl' => 5,
            ])
            ->recordClasses('master-client-card')
            ->recordActions([
                ViewAction::make()
                    ->label('Ver más')
                    ->url(fn (MasterClient $record): string => MasterClientResource::getUrl('view', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make()
                    ->authorize('delete')
                    ->authorizationTooltip(),
            ])
            ->emptyStateHeading('No hay clientes registrados')
            ->emptyStateDescription('Registra un cliente o importa un archivo para comenzar.');
    }
}
