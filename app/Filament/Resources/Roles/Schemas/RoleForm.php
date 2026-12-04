<?php

namespace App\Filament\Resources\Roles\Schemas;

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
                    ->unique(ignoreRecord: true),
                Select::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'nombre')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('permissions')
                    ->label('Permisos')
                    ->relationship(
                        'permissions',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('guard_name', 'web'),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (Permission $record): string => self::permissionLabel($record->name),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->required()
                    ->minItems(1)
                    ->columnSpanFull(),
            ]);
    }

    private static function permissionLabel(string $permission): string
    {
        return match ($permission) {
            'companies.view' => 'Ver empresas',
            'companies.create' => 'Crear empresas',
            'companies.update' => 'Editar empresas',
            'companies.users.manage' => 'Gestionar accesos a empresas',
            'catalog.view' => 'Consultar catálogo maestro',
            'catalog.manage' => 'Gestionar catálogo maestro',
            'company_catalog.view' => 'Ver productos asignados',
            'company_catalog.manage' => 'Gestionar productos asignados',
            'clients.view' => 'Ver clientes',
            'clients.manage' => 'Gestionar clientes',
            'valuations.view' => 'Ver valorizaciones y cotizaciones',
            'valuations.create' => 'Crear valorizaciones',
            'valuations.unlock' => 'Desbloquear productos',
            default => $permission,
        };
    }
}
