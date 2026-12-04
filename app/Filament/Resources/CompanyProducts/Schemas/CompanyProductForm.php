<?php

namespace App\Filament\Resources\CompanyProducts\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CompanyProductForm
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
                                    ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'company_catalog.manage'))
                                    ->select('company_id'),
                            );
                        },
                    )
                    ->searchable()
                    ->preload()
                    ->disabledOn('edit')
                    ->required(),
                Select::make('master_product_id')
                    ->label('Producto o repuesto maestro')
                    ->relationship('masterProduct', 'description')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('company_code')
                    ->label('Código para esta empresa')
                    ->default(null),
                TextInput::make('price')
                    ->label('Precio')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                Select::make('currency')
                    ->label('Moneda')
                    ->options([
                        'PEN' => 'Soles (PEN)',
                        'USD' => 'Dólares (USD)',
                    ])
                    ->required(),
                Toggle::make('is_active')
                    ->label('Disponible')
                    ->default(true)
                    ->required(),
            ]);
    }
}
