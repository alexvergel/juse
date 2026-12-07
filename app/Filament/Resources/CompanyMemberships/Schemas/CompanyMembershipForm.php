<?php

namespace App\Filament\Resources\CompanyMemberships\Schemas;

use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CompanyMembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->label('Empresa')
                    ->relationship(
                        'company',
                        'legal_name',
                        modifyQueryUsing: function (Builder $query): Builder {
                            $user = auth()->user();

                            if (! $user instanceof User) {
                                return $query->whereRaw('1 = 0');
                            }

                            if ($user->hasRole('super_admin')) {
                                return $query->where('is_active', true);
                            }

                            return $query->whereIn(
                                'companies.id',
                                $user->companyMemberships()
                                    ->where('is_active', true)
                                    ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                                    ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'companies.users.manage'))
                                    ->select('company_id'),
                            );
                        },
                    )
                    ->searchable()
                    ->preload()
                    ->disabledOn('edit')
                    ->required(),
                Select::make('user_id')
                    ->label('Usuario')
                    ->relationship('user', 'first_names')
                    ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name)
                    ->searchable(['first_names', 'paternal_surname'])
                    ->preload()
                    ->required(),
                Select::make('role_id')
                    ->label('Rol en la empresa')
                    ->relationship(
                        'role',
                        'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->with('area')
                            ->where('guard_name', 'web')
                            ->whereNotIn('name', ['super_admin', 'catalog_manager']),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (Role $record): string => $record->area === null
                            ? $record->display_name
                            : "{$record->area->nombre} · {$record->display_name}",
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Toggle::make('is_active')
                    ->label('Acceso activo')
                    ->default(true)
                    ->required(),
            ]);
    }
}
