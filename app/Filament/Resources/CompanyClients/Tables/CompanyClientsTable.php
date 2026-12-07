<?php

namespace App\Filament\Resources\CompanyClients\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompanyClientsTable
{
    public static function configure(Table $table, bool $readOnly = false): Table
    {
        $table
            ->columns([
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('masterClient.legal_name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('masterClient.tax_id')
                    ->label('RUC / documento')
                    ->searchable(),
                TextColumn::make('masterClient.email')
                    ->label('Correo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('masterClient.phone')
                    ->label('Teléfono')
                    ->toggleable(),
            ])
            ->filters([
                //
            ]);

        if (! $readOnly) {
            $table->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
        }

        return $table;
    }
}
