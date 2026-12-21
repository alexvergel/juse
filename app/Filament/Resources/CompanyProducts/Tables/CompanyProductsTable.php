<?php

namespace App\Filament\Resources\CompanyProducts\Tables;

use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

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
                    ->numeric(decimalPlaces: 2)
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
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'administracion'),
            ]);
    }
}
