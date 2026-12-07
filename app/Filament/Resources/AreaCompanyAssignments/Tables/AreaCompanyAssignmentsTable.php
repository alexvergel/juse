<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AreaCompanyAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Área')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('companies_count')
                    ->label('Empresas asignadas')
                    ->counts('companies')
                    ->sortable(),
                TextColumn::make('roles_count')
                    ->label('Roles del área')
                    ->counts('roles')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Asignar empresas'),
            ]);
    }
}
