<?php

namespace App\Filament\Resources\CompanyProducts\Tables;

use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Services\Valuations\ProductBlocker;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompanyProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->groups([
                Group::make('company_id')
                    ->label('Empresa')
                    ->getTitleFromRecordUsing(fn (CompanyProduct $record): string => $record->company->legal_name)
                    ->collapsible(),
            ])
            ->defaultGroup('company_id')
            ->groupingSettingsHidden()
            ->collapsedGroupsByDefault()
            ->columns([
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('masterProduct.rubro')
                    ->label('Rubro')
                    ->formatStateUsing(fn (string $state): string => MasterProduct::RUBROS[$state] ?? $state)
                    ->searchable(),
                TextColumn::make('masterProduct.type')
                    ->label('Tipo de registro')
                    ->formatStateUsing(fn (string $state): string => $state === 'spare_part' ? 'Repuesto' : 'Producto')
                    ->searchable(),
                TextColumn::make('masterProduct.product_category')
                    ->label('Tipo de producto')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? $state : 'Sin clasificar')
                    ->searchable(),
                TextColumn::make('masterProduct.code')
                    ->label('Código maestro')
                    ->searchable(),
                TextColumn::make('masterProduct.description')
                    ->label('Descripción')
                    ->searchable(),
                TextColumn::make('company_code')
                    ->label('Código de empresa')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Precio')
                    ->numeric(decimalPlaces: 2, locale: fn (CompanyProduct $record): ?string => $record->currency === 'PEN' ? 'en_US' : null)
                    ->sortable(),
                TextColumn::make('currency')
                    ->label('Moneda')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Disponible')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('rubro')
                    ->label('Rubro')
                    ->options(MasterProduct::RUBROS)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('masterProduct', fn (Builder $q): Builder => $q->where('rubro', $data['value']))
                        : $query),
                SelectFilter::make('type')
                    ->label('Tipo de registro')
                    ->options([
                        'product' => 'Producto',
                        'spare_part' => 'Repuesto',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('masterProduct', fn (Builder $q): Builder => $q->where('type', $data['value']))
                        : $query),
            ])
            ->recordActions([
                Action::make('checkAvailability')
                    ->label('Disponibilidad')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('gray')
                    ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'cotizacion')
                    ->modalHeading(fn (CompanyProduct $record): string => $record->masterProduct->description)
                    ->modalDescription('Consulta si este producto está disponible o dentro del periodo de bloqueo para un cliente específico.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->schema([
                        Select::make('company_client_id')
                            ->label('Cliente')
                            ->searchable()
                            ->live()
                            ->options(fn (CompanyProduct $record): array => $record->company->clients()
                                ->with('masterClient')
                                ->whereHas('masterClient')
                                ->get()
                                ->mapWithKeys(fn ($client): array => [
                                    $client->id => $client->masterClient->legal_name.(filled($client->masterClient->tax_id) ? ' — '.$client->masterClient->tax_id : ''),
                                ])
                                ->all()),
                        TextEntry::make('availability_status')
                            ->label('Estado para el cliente')
                            ->state(function (CompanyProduct $record, Get $get): string {
                                $clientId = $get('company_client_id');

                                if (! is_numeric($clientId)) {
                                    return 'Selecciona un cliente para consultar.';
                                }

                                $blocker = app(ProductBlocker::class);
                                $lastUse = $blocker->latestUseDates($record->company_id, (int) $clientId, [$record->id])->get($record->id);
                                $blockedUntil = $blocker->blockedUntil($lastUse, $record->company->product_block_days);

                                if ($blockedUntil === null) {
                                    return 'Disponible para valorizar.';
                                }

                                return 'Bloqueado hasta '.$blockedUntil->format('d/m/Y H:i');
                            }),
                    ]),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'administracion'),
            ]);
    }
}
