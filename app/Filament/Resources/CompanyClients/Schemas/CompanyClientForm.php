<?php

namespace App\Filament\Resources\CompanyClients\Schemas;

use App\Models\Company;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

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
                    ->live()
                    ->required()
                    ->disabledOn('edit'),
                Select::make('master_client_id')
                    ->label('Cliente maestro')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, Get $get): array => self::searchMasterClients($search, $get))
                    ->getOptionLabelUsing(fn ($value, Get $get): ?string => self::selectedMasterClientLabel($value, $get))
                    ->createOptionForm([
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
                        TextInput::make('email')
                            ->label('Correo')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->maxLength(40),
                    ])
                    ->createOptionUsing(fn (array $data, Get $get): int => self::createMasterClient($data, $get))
                    ->required()
                    ->disabled(fn (Get $get): bool => self::authorizedCompany($get('company_id')) === null),
                Textarea::make('delivery_address')
                    ->label('Lugar de entrega')
                    ->maxLength(255),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function searchMasterClients(string $search, Get $get): array
    {
        $company = self::authorizedCompany($get('company_id'));

        if ($company === null) {
            return [];
        }

        $user = Filament::auth()->user();
        $clients = MasterClient::query();

        if (! $user instanceof User) {
            return [];
        }

        if (! $user->hasRole('super_admin')) {
            $clients->where(function (Builder $query) use ($company, $user): void {
                $query->whereHas('companyClients', fn (Builder $associationQuery) => $associationQuery->where('company_id', $company->id))
                    ->orWhere('created_by', $user->id);
            });
        }

        return $clients
            ->where(function (Builder $query) use ($search): void {
                $query->where('legal_name', 'like', "%{$search}%")
                    ->orWhere('tax_id', 'like', "%{$search}%");
            })
            ->orderBy('legal_name')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (MasterClient $client): array => [
                $client->id => self::masterClientLabel($client),
            ])
            ->all();
    }

    private static function selectedMasterClientLabel(mixed $value, Get $get): ?string
    {
        $company = self::authorizedCompany($get('company_id'));

        if ($company === null || ! is_numeric($value)) {
            return null;
        }

        $user = Filament::auth()->user();
        $client = MasterClient::query()->find($value);

        if (! $user instanceof User || ! $client instanceof MasterClient) {
            return null;
        }

        $isAvailable = $user->hasRole('super_admin')
            || $client->created_by === $user->id
            || $company->clients()->where('master_client_id', $client->id)->exists();

        return $isAvailable ? self::masterClientLabel($client) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function createMasterClient(array $data, Get $get): int
    {
        $company = self::authorizedCompany($get('company_id'));
        $user = Filament::auth()->user();

        if ($company === null || ! $user instanceof User) {
            throw ValidationException::withMessages([
                'company_id' => 'No tienes permiso para registrar clientes en esta empresa.',
            ]);
        }

        $taxId = filled($data['tax_id'] ?? null) ? trim((string) $data['tax_id']) : null;
        $client = $taxId === null
            ? null
            : MasterClient::query()->firstOrCreate(
                ['tax_id' => $taxId],
                [
                    'created_by' => $user->id,
                    'legal_name' => trim((string) $data['legal_name']),
                    'fiscal_address' => filled($data['fiscal_address'] ?? null) ? trim($data['fiscal_address']) : null,
                    'email' => filled($data['email'] ?? null) ? trim($data['email']) : null,
                    'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
                ],
            );

        if (! $client instanceof MasterClient) {
            $client = MasterClient::query()->create([
                'created_by' => $user->id,
                'legal_name' => trim((string) $data['legal_name']),
                'tax_id' => $taxId,
                'fiscal_address' => filled($data['fiscal_address'] ?? null) ? trim($data['fiscal_address']) : null,
                'email' => filled($data['email'] ?? null) ? trim($data['email']) : null,
                'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            ]);
        }

        $isAvailable = $user->hasRole('super_admin')
            || $client->created_by === $user->id
            || $company->clients()->where('master_client_id', $client->id)->exists();

        if (! $isAvailable) {
            throw ValidationException::withMessages([
                'master_client_id' => 'Este cliente ya está registrado en otra empresa. Solicita a un administrador que lo habilite.',
            ]);
        }

        return $client->getKey();
    }

    private static function authorizedCompany(mixed $companyId): ?Company
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! is_numeric($companyId)) {
            return null;
        }

        $company = Company::query()
            ->where('is_active', true)
            ->find($companyId);

        if (! $company instanceof Company || ! $user->hasCompanyPermission($company, 'clients.manage')) {
            return null;
        }

        return $company;
    }

    private static function masterClientLabel(MasterClient $client): string
    {
        return filled($client->tax_id)
            ? "{$client->legal_name} — {$client->tax_id}"
            : $client->legal_name;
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
