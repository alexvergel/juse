<?php

namespace App\Filament\Resources\MasterClients\Schemas;

use App\Exceptions\MigoApiException;
use App\Models\CompanyRucLookup;
use App\Models\MasterClient;
use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use App\Services\CompanyLogoProcessor;
use App\Services\MigoApiClient;
use App\Services\RucLookupSynchronizer;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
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
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use LogicException;
use RuntimeException;

class MasterClientForm
{
    public static function configure(Schema $schema, ?Model $record = null): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'xl' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Datos del cliente')
                            ->icon(Heroicon::OutlinedBuildingOffice)
                            ->columns(2)
                            ->schema(self::fields(
                                enforceUniqueTaxId: true,
                                ignoredRecordId: $record?->getKey(),
                            )),
                        Grid::make(['default' => 1])
                            ->schema([
                                Section::make('Actividad y situación en padrones')
                                    ->icon(Heroicon::OutlinedChartBar)
                                    ->columns(['default' => 1, 'md' => 2, '2xl' => 3])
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
                                Section::make('Logotipo del cliente')
                                    ->icon(Heroicon::OutlinedPhoto)
                                    ->schema([
                                        self::logoPathField(),
                                    ]),
                            ]),
                    ]),
                Section::make('Direcciones y operación')
                    ->icon(Heroicon::OutlinedMapPin)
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
                    ->icon(Heroicon::OutlinedUserGroup)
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
                            ])
                            ->suffixAction(
                                Action::make('lookupReniec')
                                    ->label('Consultar en RENIEC')
                                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                                    ->tooltip('Consultar en RENIEC')
                                    ->modalHeading('Consultar identidad en RENIEC')
                                    ->modalDescription('El resultado puede completar el nombre del encargado. Revisa los datos antes de guardar.')
                                    ->modalSubmitActionLabel('Consultar')
                                    ->schema([
                                        TextInput::make('admin_password')
                                            ->label('Contraseña de administrador')
                                            ->placeholder('Ingresa tu contraseña')
                                            ->password()
                                            ->autocomplete('current-password')
                                            ->required(),
                                        Checkbox::make('replace_existing_name')
                                            ->label('Reemplazar el nombre actual del encargado')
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
                                            ['dni' => $schemaGet('contact_person_dni')],
                                            ['dni' => ['required', 'digits:8']],
                                        )->validate();

                                        if (! self::confirmApiPassword($data['admin_password'] ?? null)) {
                                            return;
                                        }

                                        $dni = (string) $schemaGet('contact_person_dni');

                                        try {
                                            $result = $apiPeruClient->lookupDni($dni);
                                        } catch (ApiPeruException $exception) {
                                            Notification::make()
                                                ->danger()
                                                ->title('No se pudo consultar RENIEC')
                                                ->body($exception->getMessage())
                                                ->send();

                                            return;
                                        }

                                        $fullName = is_string($result['nombre_completo'] ?? null)
                                            ? Str::upper(Str::squish($result['nombre_completo']))
                                            : '';

                                        if ($fullName === '') {
                                            Notification::make()
                                                ->warning()
                                                ->title('Nombre no disponible')
                                                ->body('RENIEC no devolvió un nombre para este DNI. Verifica el número o ingresa el nombre manualmente.')
                                                ->send();

                                            return;
                                        }

                                        $shouldUpdateName = ! filled($schemaGet('contact_person'))
                                            || (bool) ($data['replace_existing_name'] ?? false);

                                        if ($shouldUpdateName) {
                                            $schemaSet('contact_person', $fullName);
                                        }

                                        Notification::make()
                                            ->success()
                                            ->title('Consulta de RENIEC completada')
                                            ->body($shouldUpdateName
                                                ? 'Se completó el nombre del encargado. Revisa los datos antes de guardar.'
                                                : 'Se conservó el nombre del encargado que ya estaba registrado.')
                                            ->send();
                                    }),
                            ),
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
            ]);
    }

    /**
     * @return array<int, TextInput|Textarea|ToggleButtons>
     */
    public static function fields(bool $enforceUniqueTaxId = false, int|string|null $ignoredRecordId = null): array
    {
        $taxIdRules = [];

        if ($enforceUniqueTaxId) {
            $uniqueRule = Rule::unique('master_clients', 'tax_id');

            if ($ignoredRecordId !== null) {
                $uniqueRule->ignore($ignoredRecordId);
            }

            $taxIdRules[] = $uniqueRule;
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
                ->rules($taxIdRules)
                ->suffixAction(
                    Action::make('lookupRuc')
                        ->label('Buscar datos del RUC')
                        ->icon(Heroicon::OutlinedMagnifyingGlass)
                        ->tooltip('Buscar datos del RUC')
                        ->modalHeading('Buscar datos del RUC')
                        ->modalDescription('Los datos disponibles se completarán en el formulario. Revísalos antes de guardar el cliente.')
                        ->modalSubmitActionLabel('Buscar')
                        ->schema([
                            Select::make('source')
                                ->label('Origen')
                                ->options([
                                    'system' => 'Sistema',
                                    'migo' => 'MIGO',
                                    'api' => 'API Perú',
                                ])
                                ->default(fn (): string => filled(config('services.migo.key'))
                                    ? 'migo'
                                    : (filled(config('services.apiperu.key')) ? 'api' : 'system'))
                                ->live()
                                ->required(),
                            TextInput::make('admin_password')
                                ->label('Contraseña de administrador')
                                ->placeholder('Ingresa tu contraseña')
                                ->password()
                                ->autocomplete('current-password')
                                ->visible(fn (Get $get): bool => in_array($get('source'), ['migo', 'api'], true))
                                ->required(fn (Get $get): bool => in_array($get('source'), ['migo', 'api'], true)),
                            Checkbox::make('replace_existing_data')
                                ->label('Reemplazar los datos existentes con el resultado')
                                ->default(false),
                        ])
                        ->visible(fn (): bool => self::canQueryApi())
                        ->action(function (
                            array $data,
                            Get $schemaGet,
                            Set $schemaSet,
                            ApiPeruClient $apiPeruClient,
                            MigoApiClient $migoApiClient,
                            RucLookupSynchronizer $rucLookupSynchronizer,
                        ): void {
                            self::authorizeApiQuery();
                            Validator::make(
                                ['ruc' => $schemaGet('tax_id')],
                                ['ruc' => ['required', 'digits:11']],
                            )->validate();

                            $ruc = (string) $schemaGet('tax_id');
                            $source = $data['source'] ?? 'system';
                            Validator::make(
                                ['source' => $source],
                                ['source' => ['required', Rule::in(['system', 'migo', 'api'])]],
                            )->validate();

                            if ($source === 'system') {
                                $existingClient = MasterClient::query()
                                    ->where('tax_id', $ruc)
                                    ->first();

                                if ($existingClient instanceof MasterClient) {
                                    $rucLookupSynchronizer->sync($existingClient);
                                }
                            }

                            $lookup = CompanyRucLookup::query()
                                ->where('tax_id', $ruc)
                                ->first();
                            $fromCache = $lookup instanceof CompanyRucLookup;
                            $rucData = $fromCache ? $lookup->main_data : [];
                            $representatives = [];
                            $representativesError = null;

                            if ($source === 'system' && ! $fromCache) {
                                Notification::make()
                                    ->warning()
                                    ->title('Datos no disponibles')
                                    ->body('Este RUC no tiene datos guardados. Selecciona MIGO o API Perú para consultar el registro.')
                                    ->send();

                                return;
                            }

                            if (
                                in_array($source, ['migo', 'api'], true)
                                && ! self::confirmApiPassword($data['admin_password'] ?? null)
                            ) {
                                return;
                            }

                            $activitiesUnavailable = false;
                            $representativesUnavailable = false;

                            if ($source === 'migo' && ! $fromCache) {
                                try {
                                    $rucData = $migoApiClient->lookupRuc($ruc);
                                } catch (MigoApiException $exception) {
                                    Notification::make()
                                        ->danger()
                                        ->title('No se pudo consultar el RUC')
                                        ->body($exception->getMessage())
                                        ->send();

                                    return;
                                }

                                try {
                                    $rucData['actividades_economicas'] = $migoApiClient->lookupRucActivities($ruc);
                                } catch (MigoApiException) {
                                    $rucData['actividades_economicas'] = [];
                                    $activitiesUnavailable = true;
                                }

                                try {
                                    $representatives = $migoApiClient->lookupRucRepresentatives($ruc);
                                } catch (MigoApiException $exception) {
                                    $representativesUnavailable = true;
                                    $representativesError = $exception->getMessage();
                                }
                            }

                            if ($source === 'api' && ! $fromCache) {
                                try {
                                    $rucData = $apiPeruClient->lookupRuc($ruc);
                                } catch (ApiPeruException $exception) {
                                    Notification::make()
                                        ->danger()
                                        ->title('No se pudo consultar el RUC')
                                        ->body($exception->getMessage())
                                        ->send();

                                    return;
                                }

                                try {
                                    $representatives = $apiPeruClient->lookupRucRepresentatives($ruc);
                                } catch (ApiPeruException $exception) {
                                    $representativesUnavailable = true;
                                    $representativesError = $exception->getMessage();
                                }
                            }

                            if (! is_array($rucData)) {
                                throw new LogicException('No se pudo cargar el registro del RUC.');
                            }

                            if (! $fromCache) {
                                $lookup = CompanyRucLookup::query()->create([
                                    'tax_id' => $ruc,
                                    'main_data' => $rucData,
                                    'establishments' => [],
                                    'representatives' => $representatives,
                                    'establishments_error' => null,
                                    'representatives_error' => $representativesError,
                                    'fetched_at' => now(),
                                ]);
                            }

                            self::applyRucDataToForm(
                                $rucData,
                                (bool) ($data['replace_existing_data'] ?? false),
                                $schemaGet,
                                $schemaSet,
                            );

                            $notification = Notification::make()
                                ->title('Datos del RUC cargados')
                                ->body($activitiesUnavailable || $representativesUnavailable
                                    ? 'Se cargaron los datos principales, pero no se pudo consultar '.implode(' y ', array_filter([
                                        $activitiesUnavailable ? 'la actividad económica' : null,
                                        $representativesUnavailable ? 'los representantes legales' : null,
                                    ])).'.'
                                    : ($fromCache
                                        ? 'Se cargaron los datos guardados. Revisa la información antes de guardar.'
                                        : 'Se completaron los campos disponibles. Revisa la información antes de guardar.'));

                            if ($activitiesUnavailable || $representativesUnavailable) {
                                $notification->warning();
                            } else {
                                $notification->success();
                            }

                            $notification->send();
                        }),
                ),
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

    private static function logoPathField(): FileUpload
    {
        return FileUpload::make('logo_path')
            ->label('Logotipo del cliente')
            ->placeholder('Arrastra el logotipo aquí o selecciona un archivo')
            ->image()
            ->imageEditor()
            ->imageEditorViewportWidth(600)
            ->imageEditorViewportHeight(200)
            ->imageEditorAspectRatioOptions([null, '16:9', '4:3', '3:2', '1:1'])
            ->imageEditorEmptyFillColor('#FFFFFF')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120)
            ->disk('public')
            ->directory('client-logos')
            ->saveUploadedFileUsing(function (
                TemporaryUploadedFile $file,
                CompanyLogoProcessor $processor,
            ): string {
                $imageContents = file_get_contents($file->getRealPath());

                if ($imageContents === false) {
                    throw new RuntimeException('No se pudo leer el logotipo cargado.');
                }

                return $processor->storeWebp(
                    $imageContents,
                    'client-logos',
                    $file->getClientOriginalName(),
                );
            })
            ->getUploadedFileUsing(static function (
                BaseFileUpload $component,
                string $file,
                string|array|null $storedFileNames,
            ): ?array {
                $uploadedFile = $component->getUploadedFile($file, $storedFileNames);

                if ($uploadedFile === null) {
                    return $uploadedFile;
                }

                if (! is_string($uploadedFile['url'])) {
                    throw new RuntimeException('No se pudo resolver la ruta de vista previa del logotipo.');
                }

                $urlParts = parse_url($uploadedFile['url']);

                if (
                    ! is_array($urlParts)
                    || ! is_string($urlParts['path'] ?? null)
                    || $urlParts['path'] === ''
                ) {
                    throw new RuntimeException('No se pudo resolver la ruta de vista previa del logotipo.');
                }

                $uploadedFile['url'] = $urlParts['path'];

                if (isset($urlParts['query'])) {
                    $uploadedFile['url'] .= '?'.$urlParts['query'];
                }

                return $uploadedFile;
            })
            ->default(null)
            ->columnSpanFull();
    }

    /**
     * @param  array<string, mixed>  $rucData
     */
    private static function applyRucDataToForm(
        array $rucData,
        bool $replaceExistingData,
        Get $get,
        Set $set,
    ): void {
        $clientData = is_array($rucData['client_record'] ?? null)
            ? $rucData['client_record']
            : null;

        if ($clientData !== null) {
            self::applyClientRecordToForm(
                $clientData,
                $replaceExistingData,
                $get,
                $set,
            );
        }

        $legalName = self::normalizeRucText($rucData['nombre_o_razon_social'] ?? null);

        if ($legalName !== null && (! filled($get('legal_name')) || $replaceExistingData)) {
            $set('legal_name', Str::upper($legalName));
        }

        $fiscalAddress = self::normalizeRucText(
            $rucData['direccion_completa'] ?? $rucData['direccion'] ?? null,
        );

        if ($fiscalAddress !== null && (! filled($get('fiscal_address')) || $replaceExistingData)) {
            $set('fiscal_address', Str::upper($fiscalAddress));
        }

        $status = self::normalizeRucText($rucData['estado'] ?? $rucData['estado_del_contribuyente'] ?? null);
        $condition = self::normalizeRucText($rucData['condicion'] ?? $rucData['condicion_de_domicilio'] ?? null);
        $registryStatus = implode(' - ', array_filter([
            $status === null ? null : Str::upper($status),
            $condition === null ? null : Str::upper($condition),
        ]));

        if ($registryStatus !== '' && (! filled($get('tax_registry_status')) || $replaceExistingData)) {
            $set('tax_registry_status', $registryStatus);
        }

        $activities = $rucData['actividades_economicas'] ?? [];

        if (is_array($activities)) {
            $primaryActivity = self::normalizeRucText(
                $activities['actividad_economica_rev4_principal']
                    ?? $activities['actividad_economica_rev3_principal']
                    ?? null,
            );
            $secondaryActivity = self::normalizeRucText(
                $activities['actividad_economica_rev4_secundaria']
                    ?? $activities['actividad_economica_rev3_secundaria']
                    ?? null,
            );
            $employeeCount = $activities['numero_trabajadores'] ?? null;

            if ($primaryActivity !== null && (! filled($get('primary_activity')) || $replaceExistingData)) {
                $set('primary_activity', Str::upper($primaryActivity));
            }

            if ($secondaryActivity !== null && (! filled($get('secondary_activity')) || $replaceExistingData)) {
                $set('secondary_activity', Str::upper($secondaryActivity));
            }

            if (
                is_numeric($employeeCount)
                && (int) $employeeCount >= 0
                && (! filled($get('employee_count')) || $replaceExistingData)
            ) {
                $set('employee_count', (int) $employeeCount);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $clientData
     */
    private static function applyClientRecordToForm(
        array $clientData,
        bool $replaceExistingData,
        Get $get,
        Set $set,
    ): void {
        self::setRecordField($get, $set, 'legal_name', $clientData['legal_name'] ?? null, $replaceExistingData);
        self::setRecordField($get, $set, 'status', $clientData['status'] ?? null, true);
        self::setRecordField($get, $set, 'logo_path', $clientData['logo_path'] ?? null, $replaceExistingData);
        self::setRecordField($get, $set, 'phone', $clientData['phone'] ?? null, $replaceExistingData);
        self::setRecordField(
            $get,
            $set,
            'fiscal_address',
            $clientData['fiscal_address'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField($get, $set, 'email', $clientData['email'] ?? null, $replaceExistingData);
        self::setRecordField(
            $get,
            $set,
            'employee_count',
            $clientData['employee_count'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'primary_activity',
            $clientData['primary_activity'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'secondary_activity',
            $clientData['secondary_activity'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField($get, $set, 'reinfo', $clientData['reinfo'] ?? null, $replaceExistingData);
        self::setRecordField(
            $get,
            $set,
            'tax_registry_status',
            $clientData['tax_registry_status'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'productive_site_address',
            $clientData['productive_site_address'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'deposit_address',
            $clientData['deposit_address'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'invoice_documents',
            $clientData['invoice_documents'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField($get, $set, 'grr', $clientData['grr'] ?? null, $replaceExistingData);
        self::setRecordField(
            $get,
            $set,
            'transport_assumed_by',
            $clientData['transport_assumed_by'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'requester_area',
            $clientData['requester_area'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'contact_person',
            $clientData['contact_person'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'contact_person_dni',
            $clientData['contact_person_dni'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField($get, $set, 'manager', $clientData['manager'] ?? null, $replaceExistingData);
        self::setRecordField(
            $get,
            $set,
            'record_date',
            $clientData['record_date'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField($get, $set, 'notes', $clientData['notes'] ?? null, $replaceExistingData);
    }

    private static function setRecordField(
        Get $get,
        Set $set,
        string $field,
        mixed $value,
        bool $replaceExistingData,
    ): void {
        if (! filled($get($field)) || $replaceExistingData) {
            $set($field, $value);
        }
    }

    private static function normalizeRucText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = Str::squish((string) $value);

        return $text === '' || $text === '-' ? null : $text;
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
                ->body('No se realizó ninguna consulta al proveedor.')
                ->send();

            return false;
        }

        return true;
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
