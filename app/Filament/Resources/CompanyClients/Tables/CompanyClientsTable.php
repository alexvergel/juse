<?php

namespace App\Filament\Resources\CompanyClients\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompanyClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('legal_name')
                    ->label('Nombre o razón social')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tax_id')
                    ->label('RUC / documento')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label('Teléfono')
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
