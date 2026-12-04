<?php

namespace App\Filament\Resources\CompanyClients\Schemas;

use App\Models\Company;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class CompanyClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->label('Empresa')
                    ->options(fn (): array => self::manageableCompanies())
                    ->searchable()
                    ->required()
                    ->disabledOn('edit'),
                TextInput::make('legal_name')
                    ->label('Nombre o razón social')
                    ->required()
                    ->maxLength(255),
                TextInput::make('tax_id')
                    ->label('RUC / documento')
                    ->maxLength(20),
                Textarea::make('fiscal_address')
                    ->label('Domicilio fiscal')
                    ->maxLength(255),
                Textarea::make('delivery_address')
                    ->label('Lugar de entrega')
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Correo')
                    ->email()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Teléfono')
                    ->tel()
                    ->maxLength(40),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function manageableCompanies(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $companies = Company::query()->where('is_active', true);

        if (! $user->hasRole('super_admin')) {
            $companies->whereIn(
                'companies.id',
                $user->companyMemberships()
                    ->where('is_active', true)
                    ->whereHas('company', fn (Builder $query) => $query->where('is_active', true))
                    ->whereHas('role.permissions', fn (Builder $query) => $query->where('name', 'clients.manage'))
                    ->select('company_id'),
            );
        }

        return $companies->orderBy('legal_name')->pluck('legal_name', 'id')->all();
    }
}
