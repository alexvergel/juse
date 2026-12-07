<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Models\Role;
use App\Services\PanelCatalog;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Rol')
                    ->formatStateUsing(fn (string $state, Role $record): string => $record->display_name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('area.nombre')
                    ->label('Área')
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label('Permisos')
                    ->counts('permissions')
                    ->sortable(),
                TextColumn::make('panel_ids')
                    ->label('Paneles habilitados')
                    ->formatStateUsing(fn (Role $record): string => PanelCatalog::labels($record->panel_ids) ?: 'Sin panel asignado'),
                TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
