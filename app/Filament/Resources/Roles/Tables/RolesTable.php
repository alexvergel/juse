<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Models\Role;
use App\Services\PanelCatalog;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
                    ->searchable(query: function ($query, string $search) {
                        $matches = Role::where('guard_name', 'web')->get()->filter(fn ($role) => str_contains(mb_strtolower($role->display_name), mb_strtolower($search)))->modelKeys();

                        return $query->where(fn ($q) => $q->whereIn('roles.id', $matches)->orWhere('roles.name', 'like', '%'.$search.'%'));
                    })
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
                    ->state(fn (Role $record) => array_values(array_map(
                        fn ($id) => PanelCatalog::labels([$id]),
                        array_unique($record->panel_ids ?? [])
                    )))
                    ->badge()->wrap()->placeholder('Sin panel asignado'),
                TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->sortable(),
            ])
            ->stackedOnMobile()
            ->filters([
                SelectFilter::make('area_id')->label('Área')->relationship('area', 'nombre'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
