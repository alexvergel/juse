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
                    ->label('Nombre del rol')
                    ->required()
                    ->maxLength(125)
                    ->disabled(fn (?Role $record): bool => $record?->isSystemRole() ?? false)
                    ->helperText('Los nombres internos de roles predefinidos se mantienen para no afectar accesos existentes.')
                    ->unique(ignoreRecord: true),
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
