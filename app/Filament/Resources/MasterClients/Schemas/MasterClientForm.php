<?php

namespace App\Filament\Resources\MasterClients\Schemas;

use App\Models\MasterClient;
use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MasterClientForm
{
    public static function configure(Schema $schema, ?Model $record = null): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del cliente')
                    ->description('Registra sus datos principales. La empresa se vincula desde la vista de asignación de clientes.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema(self::fields(
                        enforceUniqueTaxId: true,
                        ignoredRecordId: $record?->getKey(),
                    )),
                Section::make('Actividad y situación en padrones')
                    ->description('Registra la actividad del cliente y los datos de REINFO y padrones.')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->schema([
                        TextInput::make('employee_count')
                            ->label('N.° de trabajadores')
                            ->placeholder('Ingresa la cantidad de trabajadores')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->nullable(),
                        TextInput::make('reinfo')
                            ->label('REINFO')
                            ->placeholder('Ingresa el número o estado de inscripción')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('tax_registry_status')
                            ->label('Estado en padrones')
                            ->placeholder('Ingresa el estado registrado')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        Textarea::make('primary_activity')
                            ->label('Actividad primaria')
                            ->placeholder('Describe la actividad principal')
                            ->rows(2)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        Textarea::make('secondary_activity')
                            ->label('Actividad secundaria')
                            ->placeholder('Describe la actividad secundaria')
                            ->rows(2)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                    ]),
                Section::make('Direcciones y operación')
                    ->description('Añade las ubicaciones operativas y las referencias de facturación y transporte.')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Textarea::make('productive_site_address')
                            ->label('Dirección de la sede productiva')
                            ->placeholder('Ingresa la dirección de la sede')
                            ->rows(2)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        Textarea::make('deposit_address')
                            ->label('Dirección del depósito')
                            ->placeholder('Ingresa la dirección del depósito')
                            ->rows(2)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('invoice_documents')
                            ->label('Factura y documentos')
                            ->placeholder('Indica los documentos requeridos')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('grr')
                            ->label('GRR')
                            ->placeholder('Ingresa el número o detalle de la guía')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('transport_assumed_by')
                            ->label('Transporte asumido por')
                            ->placeholder('Indica quién asume el transporte')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                    ]),
                Section::make('Responsables y seguimiento')
                    ->description('Guarda a quién contactar, el área solicitante y observaciones.')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->schema([
                        TextInput::make('requester_area')
                            ->label('Solicitante / área')
                            ->placeholder('Ingresa el solicitante o área')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('contact_person')
                            ->label('Encargado')
                            ->placeholder('Ingresa el nombre del encargado')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('contact_person_dni')
                            ->label('DNI del encargado')
                            ->placeholder('Ingresa los 8 dígitos')
                            ->inputMode('numeric')
                            ->maxLength(8)
                            ->nullable()
                            ->rules(['nullable', 'regex:/\A[0-9]{8}\z/'])
                            ->validationMessages([
                                'regex' => 'El DNI del encargado debe tener exactamente 8 dígitos.',
                            ]),
                        TextInput::make('manager')
                            ->label('Gerente')
                            ->placeholder('Ingresa el nombre del gerente')
                            ->maxLength(255)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        DatePicker::make('record_date')
                            ->label('Fecha')
                            ->nullable(),
                        Textarea::make('notes')
                            ->label('Observación')
                            ->placeholder('Añade una observación')
                            ->rows(3)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                            ->columnSpanFull(),
                    ]),
                Section::make('Acceso al correo')
                    ->description('La contraseña se cifra al guardarse. Por seguridad, solo la administra el administrador principal.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('email_password')
                            ->label('Contraseña del correo')
                            ->placeholder('Ingresa la contraseña del correo')
                            ->password()
                            ->revealable(false)
                            ->autocomplete('new-password')
                            ->nullable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->afterStateHydrated(function (mixed $state, Set $set): void {
                                if (filled($state)) {
                                    $set('email_password', null);
                                }
                            })
                            ->visible(fn (): bool => self::canManageSensitiveData())
                            ->helperText('Déjala vacía al editar para conservar la contraseña guardada.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @return array<int, TextInput|Textarea|ToggleButtons>
     */
    public static function fields(bool $enforceUniqueTaxId = false, int|string|null $ignoredRecordId = null): array
    {
        $taxIdRules = [];
        $dniRules = ['nullable', 'regex:/\A[0-9]{8}\z/'];

        if ($enforceUniqueTaxId) {
            $uniqueRule = Rule::unique('master_clients', 'tax_id');
            $uniqueDniRule = Rule::unique('master_clients', 'dni');

            if ($ignoredRecordId !== null) {
                $uniqueRule->ignore($ignoredRecordId);
                $uniqueDniRule->ignore($ignoredRecordId);
            }

            $taxIdRules[] = $uniqueRule;
            $dniRules[] = $uniqueDniRule;
        }

        return [
            TextInput::make('legal_name')
                ->label('Nombre completo / razón social')
                ->placeholder('Ingresa el nombre completo o razón social')
                ->required()
                ->maxLength(255)
                ->extraInputAttributes(self::uppercaseInputAttributes())
                ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                ->columnSpanFull(),
            ToggleButtons::make('status')
                ->label('Estado')
                ->options(MasterClient::statusOptions())
                ->colors([
                    MasterClient::STATUS_ACTIVE => 'success',
                    MasterClient::STATUS_REVIEW => 'warning',
                    MasterClient::STATUS_INACTIVE => 'gray',
                ])
                ->inline()
                ->default(MasterClient::STATUS_ACTIVE)
                ->required()
                ->rules([Rule::in(array_keys(MasterClient::statusOptions()))])
                ->columnSpanFull(),
            TextInput::make('tax_id')
                ->label('RUC')
                ->placeholder('Ingresa el RUC del cliente')
                ->inputMode('numeric')
                ->maxLength(20)
                ->nullable()
                ->rules($taxIdRules),
            TextInput::make('dni')
                ->label('DNI')
                ->placeholder('Ingresa los 8 dígitos')
                ->inputMode('numeric')
                ->maxLength(8)
                ->nullable()
                ->rules($dniRules)
                ->validationMessages([
                    'regex' => 'El DNI debe tener exactamente 8 dígitos numéricos.',
                    'unique' => 'Ya existe un cliente registrado con este DNI.',
                ])
                ->suffixAction(
                    Action::make('lookupDni')
                        ->label('Consultar DNI en API Perú')
                        ->icon(Heroicon::OutlinedMagnifyingGlass)
                        ->tooltip('Consultar DNI en API Perú')
                        ->modalHeading('Consultar DNI')
                        ->modalDescription('Ingresa tu contraseña para autorizar el consumo de una consulta. El nombre encontrado se mostrará antes de guardar el cliente.')
                        ->modalSubmitActionLabel('Consultar DNI')
                        ->schema([
                            TextInput::make('admin_password')
                                ->label('Contraseña de administrador')
                                ->placeholder('Ingresa tu contraseña')
                                ->password()
                                ->autocomplete('current-password')
                                ->required(),
                            Checkbox::make('replace_existing_name')
                                ->label('Reemplazar el nombre actual con el resultado')
                                ->default(false),
                        ])
                        ->visible(fn (): bool => self::canQueryApi())
                        ->action(function (
                            array $data,
                            Get $schemaGet,
                            Set $schemaSet,
                            ApiPeruClient $apiPeruClient,
                        ): void {
                            self::authorizeApiQuery();
                            Validator::make(
                                ['dni' => $schemaGet('dni')],
                                ['dni' => ['required', 'digits:8']],
                            )->validate();

                            if (! self::confirmApiPassword($data['admin_password'] ?? null)) {
                                return;
                            }

                            $dni = (string) $schemaGet('dni');
                            session()->forget(self::dniSessionKey($dni));

                            try {
                                $result = $apiPeruClient->lookupDni($dni);
                            } catch (ApiPeruException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('No se pudo consultar el DNI')
                                    ->body($exception->getMessage())
                                    ->send();

                                return;
                            }

                            $fullName = is_string($result['nombre_completo'] ?? null)
                                ? trim($result['nombre_completo'])
                                : '';
                            $verificationCode = is_scalar($result['codigo_verificacion'] ?? null)
                                ? trim((string) $result['codigo_verificacion'])
                                : '';

                            $schemaSet('api_dni_name', $fullName !== '' ? $fullName : null);
                            $schemaSet('api_dni_verification_code', $verificationCode !== '' ? $verificationCode : null);
                            session()->put(self::dniSessionKey($dni), [
                                'name' => $fullName,
                                'verification_code' => $verificationCode,
                            ]);

                            if (
                                $fullName !== ''
                                && (! filled($schemaGet('legal_name')) || ($data['replace_existing_name'] ?? false))
                            ) {
                                $schemaSet('legal_name', $fullName);
                            }

                            Notification::make()
                                ->success()
                                ->title($fullName !== '' ? 'DNI consultado' : 'Consulta completada')
                                ->body($fullName !== ''
                                    ? 'Revisa el nombre y confirma los datos antes de guardar el cliente.'
                                    : 'API Perú no devolvió un nombre completo para este DNI.')
                                ->send();
                        }),
                ),
            TextInput::make('api_dni_name')
                ->label('Nombre consultado en API Perú')
                ->readOnly()
                ->dehydrated(false)
                ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                    self::restoreDniValue($get('dni'), 'name', 'api_dni_name', $state, $set);
                })
                ->visible(fn (Get $get): bool => filled($get('api_dni_name'))),
            TextInput::make('api_dni_verification_code')
                ->label('Código de verificación RENIEC')
                ->readOnly()
                ->dehydrated(false)
                ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                    self::restoreDniValue($get('dni'), 'verification_code', 'api_dni_verification_code', $state, $set);
                })
                ->visible(fn (Get $get): bool => filled($get('api_dni_verification_code'))),
            TextInput::make('phone')
                ->label('Celular')
                ->placeholder('Ingresa el celular de contacto')
                ->tel()
                ->maxLength(40)
                ->nullable(),
            Textarea::make('fiscal_address')
                ->label('Domicilio fiscal')
                ->placeholder('Ingresa el domicilio fiscal')
                ->rows(2)
                ->maxLength(255)
                ->extraInputAttributes(self::uppercaseInputAttributes())
                ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                ->columnSpanFull(),
            TextInput::make('email')
                ->label('Correo')
                ->placeholder('Ingresa el correo de contacto')
                ->email()
                ->maxLength(255)
                ->nullable()
                ->columnSpanFull(),
        ];
    }

    private static function canQueryApi(): bool
    {
        return self::canManageSensitiveData();
    }

    private static function canManageSensitiveData(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    private static function authorizeApiQuery(): void
    {
        if (! self::canQueryApi()) {
            throw new AuthorizationException;
        }
    }

    private static function confirmApiPassword(mixed $password): bool
    {
        self::authorizeApiQuery();
        $user = Filament::auth()->user();

        if (
            ! $user instanceof User
            || ! is_string($password)
            || $password === ''
            || ! Hash::check($password, $user->getAuthPassword())
        ) {
            Notification::make()
                ->danger()
                ->title('Contraseña incorrecta')
                ->body('No se realizó ninguna consulta a API Perú.')
                ->send();

            return false;
        }

        return true;
    }

    private static function restoreDniValue(
        mixed $dni,
        string $resultKey,
        string $fieldName,
        mixed $state,
        Set $set,
    ): void {
        if (filled($state) || ! self::canQueryApi() || ! is_string($dni) || preg_match('/\A[0-9]{8}\z/', $dni) !== 1) {
            return;
        }

        $cachedResult = session()->get(self::dniSessionKey($dni));
        $value = is_array($cachedResult) ? ($cachedResult[$resultKey] ?? null) : null;

        if (is_string($value) && $value !== '') {
            $set($fieldName, $value);
        }
    }

    private static function dniSessionKey(string $dni): string
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return "api-peru.dni.{$user->getKey()}.{$dni}";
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
