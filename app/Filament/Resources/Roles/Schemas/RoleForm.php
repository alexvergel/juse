<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Models\Role;
use App\Services\PermissionCatalog;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(fn (?Role $record): string => $record?->isSystemRole()
                        ? 'Clave interna del rol'
                        : 'Nombre del rol')
                    ->required(fn (?Role $record): bool => ! ($record?->isSystemRole() ?? false))
                    ->maxLength(125)
                    ->disabled(fn (?Role $record): bool => $record?->isSystemRole() ?? false)
                    ->helperText('La clave interna de los roles predefinidos se conserva para mantener sus accesos.')
                    ->unique(ignoreRecord: true),
                TextInput::make('display_name')
                    ->label('Nombre del rol')
                    ->required()
                    ->maxLength(125)
                    ->visible(fn (?Role $record): bool => $record?->isSystemRole() ?? false)
                    ->helperText('Este es el nombre visible. Cambiarlo no modifica la clave interna ni los permisos del sistema.'),
                Select::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'nombre')
                    ->searchable()
                    ->preload()
                    ->required(),
                CheckboxList::make('permissions')
                    ->label('Permisos')
                    ->relationship(
                        'permissions',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('guard_name', 'web'),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (Permission $record): string => PermissionCatalog::label($record->name),
                    )
                    ->getOptionDescriptionFromRecordUsing(
                        fn (Permission $record): string => PermissionCatalog::description($record->name),
                    )
                    ->helperText('Marca cada permiso que tendrá este rol. Los permisos disponibles corresponden a funciones que el sistema valida en el código.')
                    ->columns(2)
                    ->searchable()
                    ->bulkToggleable()
                    ->columnSpanFull(),
            ]);
    }
}
