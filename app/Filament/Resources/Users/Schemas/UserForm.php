<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('first_names')
                    ->label('Nombres completos')
                    ->maxLength(120)
                    ->required(),
                TextInput::make('paternal_surname')
                    ->label('Apellido paterno')
                    ->maxLength(65)
                    ->required(),
                TextInput::make('maternal_surname')
                    ->label('Apellido materno')
                    ->maxLength(65),
                TextInput::make('username')
                    ->label('Usuario')
                    ->maxLength(8)
                    ->required()
                    ->rules(['size:8', 'regex:/\A[a-z]{8}\z/'])
                    ->unique(ignoreRecord: true),
                TextInput::make('email')
                    ->label('Correo')
                    ->email()
                    ->maxLength(255)
                    ->required(),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Select::make('roles')
                    ->label('Roles generales')
                    ->relationship(
                        'roles',
                        'name',
                        modifyQueryUsing: fn (Builder $query) => $query
                            ->where('guard_name', 'web')
                            ->whereIn('name', ['super_admin', 'catalog_manager']),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (Role $record): string => $record->display_name,
                    )
                    ->multiple()
                    ->preload(),
            ]);
    }
}
