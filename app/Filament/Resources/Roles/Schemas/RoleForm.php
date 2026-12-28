<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Models\Role;
use App\Services\PanelCatalog;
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
                    ->helperText(fn (?Role $record) => $record?->isSystemRole() ? 'Esta clave identifica al rol del sistema.' : null)
                    ->unique(ignoreRecord: true),
                TextInput::make('display_name')
                    ->label('Nombre del rol')
                    ->required()
                    ->maxLength(125)
                    ->visible(fn (?Role $record): bool => $record?->isSystemRole() ?? false)
                    ->helperText('Este es el nombre visible. Cambiarlo no modifica la clave interna ni los permisos del sistema.'),
                Select::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'nombre')->live()
                    ->searchable()
                    ->preload()
                    ->required(),
                CheckboxList::make('panel_ids')
                    ->label('Paneles disponibles')
                    ->options(PanelCatalog::options())->live()
                    ->helperText('Los usuarios con este rol solo podrán ingresar a los paneles seleccionados. Sus permisos determinan las funciones disponibles dentro de cada panel.')
                    ->columns(2)
                    ->columnSpanFull(),
                CheckboxList::make('permissions')
                    ->label('Permisos')
                    ->relationship(
                        'permissions',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('guard_name', 'web')
                            ->where('name', '!=', 'valuations.unlock'),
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
                    ->view('filament.components.access-matrix')
                    ->live()
                    ->columnSpanFull(),
            ]);
    }
}
