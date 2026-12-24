<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos personales')
                    ->columns(2)
                    ->schema(self::employeeFields()),
                Section::make('Cuenta de acceso')
                    ->columns(2)
                    ->schema(self::accountFields()),
                Section::make('Roles generales')
                    ->schema([
                        self::administratorRolesField(),
                    ]),
            ]);
    }

    /**
     * @return array<int, TextInput>
     */
    public static function employeeFields(): array
    {
        return [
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
        ];
    }

    /**
     * @return array<int, TextInput>
     */
    public static function accountFields(): array
    {
        return [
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
        ];
    }

    private static function administratorRolesField(): Select
    {
        return Select::make('roles')
            ->label('Roles generales')
            ->relationship(
                'roles',
                'name',
                modifyQueryUsing: fn (Builder $query) => $query
                    ->where('guard_name', 'web')
                    ->whereIn('name', User::ADMINISTRATOR_ROLES),
            )
            ->getOptionLabelFromRecordUsing(
                fn (Role $record): string => $record->display_name,
            )
            ->multiple()
            ->required(fn (string $operation): bool => $operation === 'create')
            ->preload();
    }
}
