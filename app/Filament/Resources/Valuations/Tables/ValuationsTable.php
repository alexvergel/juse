<?php

namespace App\Filament\Resources\Valuations\Tables;

use Filament\Actions\ViewAction;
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
                    ->sortable(),
                TextColumn::make('valued_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_name')
                    ->label('Destinatario')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client_tax_id')
                    ->label('RUC / documento')
                    ->searchable(),
                TextColumn::make('creator.name')
                    ->label('Registrado por')
                    ->toggleable(),
                TextColumn::make('total_pen')
                    ->label('Total PEN')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('total_usd')
                    ->label('Total USD')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                TextColumn::make('total_weight')
                    ->label('Peso total')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('valued_at', 'desc');
    }
}
