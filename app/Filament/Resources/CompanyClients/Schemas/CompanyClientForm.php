<?php

namespace App\Filament\Resources\CompanyClients\Schemas;

use App\Filament\Resources\MasterClients\Schemas\MasterClientForm;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompanyClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('company_id')
                    ->dehydrated(false),
                Grid::make(['default' => 1, 'xl' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Datos del cliente')
                            ->description('Revisa la ficha del cliente y define su estado para esta empresa.')
                            ->icon(Heroicon::OutlinedUserGroup)
                            ->columns(['default' => 1, 'md' => 4])
                            ->columnSpan(['default' => 'full', 'xl' => 2])
                            ->schema([
                                Select::make('master_client_id')
                                    ->label('Cliente')
                                    ->placeholder('Busca por nombre, RUC o DNI')
                                    ->searchable()
                                    ->getSearchResultsUsing(fn (string $search, Get $get): array => self::searchMasterClients($search, $get))
                                    ->getOptionLabelUsing(fn ($value, Get $get): ?string => self::selectedMasterClientLabel($value, $get))
                                    ->getSelectedRecordUsing(
                                        fn (Select $component, Get $get): ?MasterClient => self::availableMasterClient($component->getState(), $get),
                                    )
                                    ->createOptionForm(self::masterClientFields())
                                    ->createOptionModalHeading('Registrar cliente')
                                    ->createOptionUsing(fn (array $data, Get $get): int => self::createMasterClient($data, $get))
                                    ->editOptionForm(
                                        fn (Select $component): array => self::masterClientFields(
                                            $component->getSelectedRecord()?->getKey(),
                                        ),
                                    )
                                    ->editOptionModalHeading('Editar datos del cliente')
                                    ->fillEditOptionActionFormUsing(
                                        fn (Select $component): ?array => $component->getSelectedRecord()?->only([
                                            'legal_name',
                                            'tax_id',
                                            'dni',
                                            'fiscal_address',
                                            'email',
                                            'phone',
                                            'status',
                                        ]),
                                    )
                                    ->updateOptionUsing(
                                        fn (array $data, Select $component, Get $get): ?MasterClient => self::updateMasterClient($data, $component->getState(), $get),
                                    )
                                    ->required()
                                    ->disabled(fn (Get $get): bool => self::authorizedCompany($get('company_id')) === null)
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                ToggleButtons::make('status')
                                    ->label('Estado en esta empresa')
                                    ->options(CompanyClient::statusOptions())
                                    ->colors([
                                        CompanyClient::STATUS_ACTIVE => 'success',
                                        CompanyClient::STATUS_REVIEW => 'warning',
                                        CompanyClient::STATUS_INACTIVE => 'gray',
                                    ])
                                    ->inline()
                                    ->grouped()
                                    ->default(CompanyClient::STATUS_ACTIVE)
                                    ->required()
                                    ->rules([Rule::in(array_keys(CompanyClient::statusOptions()))])
                                    ->columnSpanFull(),
                                Textarea::make('delivery_address')
                                    ->label('Lugar de entrega para cotizaciones')
                                    ->placeholder('Dirección de entrega usada en las cotizaciones')
                                    ->rows(2)
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Operación y contacto')
                            ->description('Datos de recepción, logística y coordinación.')
                            ->icon(Heroicon::OutlinedClipboardDocumentList)
                            ->columns(1)
                            ->columnSpan(['default' => 'full', 'xl' => 1])
                            ->schema([
                                Textarea::make('productive_site_address')
                                    ->label('Sede productiva')
                                    ->placeholder('Dirección de la sede productiva')
                                    ->rows(2)
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                Textarea::make('deposit_address')
                                    ->label('Depósito')
                                    ->placeholder('Dirección del depósito')
                                    ->rows(2)
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('invoice_documents')
                                    ->label('Factura y documentos')
                                    ->placeholder('Persona o área de recepción')
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('grr')
                                    ->label('GRR')
                                    ->placeholder('Dato de referencia para GRR')
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('requester_area')
                                    ->label('Solicitante / área')
                                    ->placeholder('Nombre del solicitante o área')
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('contact_person')
                                    ->label('Encargado')
                                    ->placeholder('Persona encargada')
                                    ->maxLength(255)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return array<int, Section>
     */
    private static function masterClientFields(int|string|null $ignoredRecordId = null): array
    {
        return [
            Section::make('Datos del cliente')
                ->columns(2)
                ->schema(MasterClientForm::fields(ignoredRecordId: $ignoredRecordId)),
        ];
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
                    ->orWhere('tax_id', 'like', "%{$search}%")
                    ->orWhere('dni', 'like', "%{$search}%");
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
        $client = self::availableMasterClient($value, $get);

        return $client instanceof MasterClient ? self::masterClientLabel($client) : null;
    }

    private static function availableMasterClient(mixed $value, Get $get): ?MasterClient
    {
        $company = self::authorizedCompany($get('company_id'));
        $user = Filament::auth()->user();

        if ($company === null || ! $user instanceof User || ! is_numeric($value)) {
            return null;
        }

        $client = MasterClient::query()->find($value);

        if (! $client instanceof MasterClient) {
            return null;
        }

        $isAvailable = $user->hasRole('super_admin')
            || $client->created_by === $user->id
            || $company->clients()->where('master_client_id', $client->id)->exists();

        return $isAvailable ? $client : null;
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
        $dni = filled($data['dni'] ?? null) ? trim((string) $data['dni']) : null;
        $clientByTaxId = $taxId === null ? null : MasterClient::query()->where('tax_id', $taxId)->first();
        $clientByDni = $dni === null ? null : MasterClient::query()->where('dni', $dni)->first();

        if (
            $clientByTaxId instanceof MasterClient
            && $clientByDni instanceof MasterClient
            && $clientByTaxId->isNot($clientByDni)
        ) {
            throw ValidationException::withMessages([
                'dni' => 'El RUC y el DNI pertenecen a registros de clientes distintos.',
            ]);
        }

        if (
            $clientByDni instanceof MasterClient
            && $taxId !== null
            && filled($clientByDni->tax_id)
            && $clientByDni->tax_id !== $taxId
        ) {
            throw ValidationException::withMessages([
                'tax_id' => 'El DNI ya está asociado a un cliente con otro RUC.',
            ]);
        }

        $client = $clientByTaxId ?? $clientByDni;

        if (! $client instanceof MasterClient) {
            $client = MasterClient::query()->create(self::masterClientData($data) + [
                'created_by' => $user->id,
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

    /**
     * @param  array<string, mixed>  $data
     */
    private static function updateMasterClient(array $data, mixed $value, Get $get): ?MasterClient
    {
        $client = self::availableMasterClient($value, $get);

        if (! $client instanceof MasterClient) {
            throw ValidationException::withMessages([
                'master_client_id' => 'No tienes permiso para editar los datos de este cliente.',
            ]);
        }

        $taxId = filled($data['tax_id'] ?? null) ? trim((string) $data['tax_id']) : null;
        $dni = filled($data['dni'] ?? null) ? trim((string) $data['dni']) : null;

        if (
            $taxId !== null
            && MasterClient::query()->where('tax_id', $taxId)->whereKeyNot($client->getKey())->exists()
        ) {
            throw ValidationException::withMessages([
                'tax_id' => 'Ya existe un cliente registrado con este RUC.',
            ]);
        }

        if (
            $dni !== null
            && MasterClient::query()->where('dni', $dni)->whereKeyNot($client->getKey())->exists()
        ) {
            throw ValidationException::withMessages([
                'dni' => 'Ya existe un cliente registrado con este DNI.',
            ]);
        }

        $client->update(self::masterClientData($data));

        return $client->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{legal_name: string, tax_id: ?string, dni: ?string, fiscal_address: ?string, email: ?string, phone: ?string, status: string}
     */
    private static function masterClientData(array $data): array
    {
        return [
            'legal_name' => self::uppercaseState(trim((string) $data['legal_name'])) ?? '',
            'tax_id' => filled($data['tax_id'] ?? null) ? trim((string) $data['tax_id']) : null,
            'dni' => filled($data['dni'] ?? null) ? trim((string) $data['dni']) : null,
            'fiscal_address' => filled($data['fiscal_address'] ?? null)
                ? self::uppercaseState(trim($data['fiscal_address']))
                : null,
            'email' => filled($data['email'] ?? null) ? trim($data['email']) : null,
            'phone' => filled($data['phone'] ?? null)
                ? self::uppercaseState(trim($data['phone']))
                : null,
            'status' => $data['status'] ?? MasterClient::STATUS_ACTIVE,
        ];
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
        $label = "{$client->client_code} · {$client->legal_name}";

        if (filled($client->tax_id)) {
            $label .= " — {$client->tax_id}";
        }

        if (filled($client->dni)) {
            $label .= filled($client->tax_id) ? " · DNI {$client->dni}" : " — DNI {$client->dni}";
        }

        return $label;
    }

    /**
     * @return array<string, string>
     */
    private static function uppercaseInputAttributes(): array
    {
        return [
            'x-on:input.capture' => '$el.value = $el.value.toUpperCase()',
        ];
    }

    private static function uppercaseState(?string $state): ?string
    {
        return $state === null ? null : Str::upper($state);
    }
}
