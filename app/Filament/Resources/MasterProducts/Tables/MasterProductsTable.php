<?php

namespace App\Filament\Resources\MasterProducts\Tables;

use App\Models\MasterProduct;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MasterProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rubro')
                    ->label('Rubro')
                    ->formatStateUsing(fn (string $state): string => MasterProduct::RUBROS[$state] ?? $state)
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Tipo de registro')
                    ->formatStateUsing(fn (string $state): string => $state === 'spare_part' ? 'Repuesto' : 'Producto')
                    ->searchable(),
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable(),
                TextColumn::make('family')
                    ->label('Familia')
                    ->searchable(),
                TextColumn::make('subfamily')
                    ->label('Subfamilia')
                    ->searchable(),
                TextColumn::make('product_category')
                    ->label('Tipo de producto')
                    ->searchable(),
                TextColumn::make('price_pen')
                    ->label('Precio (PEN)')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('unit_of_measure')
                    ->label('Unidad')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Descripción')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('unit_weight')
                    ->label('Peso unitario')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activo')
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
                    ->options(MasterProduct::RUBROS),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
