<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use App\Services\CompanyActivityCatalog;
use App\Services\CompanyCodeGenerator;
use App\Services\CompanyLegalEntityType;
use App\Services\CompanyLogoProcessor;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Component as LivewireComponent;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class CompanyForm
{
    private const array API_FIELD_LABELS = [
        'ruc' => 'RUC',
        'nombre_o_razon_social' => 'Nombre o razón social',
        'estado' => 'Estado',
        'condicion' => 'Condición',
        'direccion' => 'Dirección',
        'direccion_completa' => 'Dirección completa',
        'departamento' => 'Departamento',
        'provincia' => 'Provincia',
        'distrito' => 'Distrito',
        'ubigeo_sunat' => 'Ubigeo SUNAT',
        'ubigeo' => 'Ubigeo',
        'es_agente_de_retencion' => 'Agente de retención',
        'es_agente_de_percepcion' => 'Agente de percepción',
        'es_agente_de_percepcion_combustible' => 'Agente de percepción de combustibles',
        'es_buen_contribuyente' => 'Buen contribuyente',
        'codigo' => 'Código',
        'tipo_establecimiento' => 'Tipo de establecimiento',
        'tipo_de_establecimiento' => 'Tipo de establecimiento',
        'actividad_economica' => 'Actividad económica',
        'tipo_de_documento' => 'Tipo de documento',
        'numero_de_documento' => 'Número de documento',
        'nombre' => 'Nombre',
        'cargo' => 'Cargo',
        'fecha_desde' => 'Vigente desde',
    ];

    public static function visualIdentityAction(string $label): Action
    {
        return Action::make('visualIdentity')
            ->label($label)
            ->icon(Heroicon::OutlinedSwatch)
            ->color('gray')
            ->modalHeading($label)
            ->modalIcon(Heroicon::OutlinedSwatch)
            ->modalIconColor('primary')
            ->modalSubmitActionLabel('Guardar identidad visual')
            ->modalAutofocus(false)
            ->fillForm(fn (LivewireComponent $livewire): array => array_intersect_key(
                $livewire->data ?? [],
                array_flip(['logo_path', 'primary_color', 'secondary_color']),
            ))
            ->schema([
                Group::make(self::visualIdentityFields())
                    ->columns(['default' => 1, 'md' => 2]),
            ])
            ->action(function (array $data, LivewireComponent $livewire): void {
                $formData = $livewire->data ?? [];

                foreach (['logo_path', 'primary_color', 'secondary_color'] as $field) {
                    $formData[$field] = $data[$field] ?? null;
                }

                $livewire->data = $formData;
            });
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make('Datos de la empresa')
                    ->icon(Heroicon::OutlinedBuildingOffice)
                    ->columns(1)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                TextInput::make('tax_id')
                                    ->label('RUC')
                                    ->placeholder('Ingresa los 11 dígitos')
                                    ->inputMode('numeric')
                                    ->maxLength(11)
                                    ->nullable()
                                    ->rules(['nullable', 'regex:/\A[0-9]{11}\z/'])
                                    ->validationMessages([
                                        'regex' => 'El RUC debe tener exactamente 11 dígitos numéricos.',
                                    ])
                                    ->live(debounce: 400)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                                    ->suffixAction(
                                        Action::make('lookupRuc')
                                            ->label('Consultar RUC en API Perú')
                                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                                            ->tooltip('Consultar RUC en API Perú')
                                            ->modalHeading('Consultar RUC')
                                            ->modalDescription('Se consultará la ficha principal y hasta dos servicios complementarios de establecimientos y representantes. La operación puede consumir hasta 3 llamadas de tu plan.')
                                            ->modalSubmitActionLabel('Consultar RUC')
                                            ->schema([
                                                TextInput::make('admin_password')
                                                    ->label('Contraseña de administrador')
                                                    ->placeholder('Ingresa tu contraseña')
                                                    ->password()
                                                    ->autocomplete('current-password')
                                                    ->required(),
                                                Checkbox::make('replace_existing_data')
                                                    ->label('Reemplazar razón social y domicilio si ya tienen datos')
                                                    ->default(false),
                                            ])
                                            ->visible(fn (): bool => self::canQueryApi())
                                            ->action(function (
                                                array $data,
                                                Get $schemaGet,
                                                Set $schemaSet,
                                                ApiPeruClient $apiPeruClient,
                                                CompanyCodeGenerator $codeGenerator,
                                            ): void {
                                                self::authorizeApiQuery();
                                                Validator::make(
                                                    ['ruc' => $schemaGet('tax_id')],
                                                    ['ruc' => ['required', 'digits:11']],
                                                )->validate();

                                                if (! self::confirmApiPassword($data['admin_password'] ?? null)) {
                                                    return;
                                                }

                                                $ruc = (string) $schemaGet('tax_id');
                                                session()->forget(self::rucSessionKey($ruc));
                                                $schemaSet('api_ruc_main_result', null);
                                                $schemaSet('api_ruc_establishments_result', null);
                                                $schemaSet('api_ruc_representatives_result', null);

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

                                                $replaceExistingData = (bool) ($data['replace_existing_data'] ?? false);
                                                $legalName = is_string($rucData['nombre_o_razon_social'] ?? null)
                                                    ? trim($rucData['nombre_o_razon_social'])
                                                    : '';

                                                if (
                                                    $legalName !== ''
                                                    && (! filled($schemaGet('legal_name')) || $replaceExistingData)
                                                ) {
                                                    $entityType = CompanyLegalEntityType::fromLegalName($legalName);
                                                    $schemaSet('legal_name', CompanyLegalEntityType::withoutSuffix($legalName));
                                                    $schemaSet('legal_entity_type', $entityType?->value);
                                                    $schemaSet('company_code', $codeGenerator->baseCode($legalName));
                                                }

                                                $fiscalAddress = $rucData['direccion_completa'] ?? $rucData['direccion'] ?? null;

                                                if (
                                                    is_string($fiscalAddress)
                                                    && trim($fiscalAddress) !== ''
                                                    && (! filled($schemaGet('fiscal_address')) || $replaceExistingData)
                                                ) {
                                                    $schemaSet('fiscal_address', $fiscalAddress);
                                                }

                                                $mainResult = self::formatApiPeruData($rucData);

                                                $establishmentsError = null;

                                                try {
                                                    $establishments = $apiPeruClient->lookupRucEstablishments($ruc);
                                                    $establishmentsResult = self::formatApiPeruRecords(
                                                        $establishments,
                                                        'Establecimiento',
                                                        'API Perú no informó establecimientos ni actividades económicas para este RUC.',
                                                    );
                                                } catch (ApiPeruException $exception) {
                                                    $establishmentsError = $exception->getMessage();
                                                    $establishmentsResult = $establishmentsError;
                                                }

                                                $representativesError = null;

                                                try {
                                                    $representatives = $apiPeruClient->lookupRucRepresentatives($ruc);
                                                    $representativesResult = self::formatApiPeruRecords(
                                                        $representatives,
                                                        'Representante',
                                                        'API Perú no informó representantes legales para este RUC.',
                                                    );
                                                } catch (ApiPeruException $exception) {
                                                    $representativesError = $exception->getMessage();
                                                    $representativesResult = $representativesError;
                                                }

                                                $schemaSet('api_ruc_main_result', $mainResult);
                                                $schemaSet('api_ruc_establishments_result', $establishmentsResult);
                                                $schemaSet('api_ruc_representatives_result', $representativesResult);
                                                self::cacheRucResults(
                                                    $ruc,
                                                    $mainResult,
                                                    $establishmentsResult,
                                                    $representativesResult,
                                                );

                                                $supplementaryErrors = array_filter([
                                                    $establishmentsError === null ? null : 'actividades/establecimientos',
                                                    $representativesError === null ? null : 'representantes legales',
                                                ]);

                                                $notification = Notification::make()
                                                    ->title('Ficha RUC consultada')
                                                    ->body($supplementaryErrors === []
                                                        ? 'Los resultados son solo de consulta y no se guardan automáticamente en la ficha de la empresa.'
                                                        : 'La ficha principal está disponible. No se pudieron consultar: '.implode(' y ', $supplementaryErrors).'. Revisa el detalle mostrado en el formulario. Los resultados no se guardan automáticamente en la ficha de la empresa.');

                                                if ($supplementaryErrors === []) {
                                                    $notification->success();
                                                } else {
                                                    $notification->warning();
                                                }

                                                $notification->send();
                                            }),
                                    ),
                                TextInput::make('company_code')
                                    ->label('ID de empresa')
                                    ->placeholder('Automático')
                                    ->disabled()
                                    ->saved()
                                    ->maxLength(30)
                                    ->extraAttributes(['class' => 'company-form__read-only-field'])
                                    ->extraInputAttributes([
                                        ...self::uppercaseInputAttributes(),
                                        'class' => 'company-form__read-only-input',
                                    ])
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                            ]),
                        TextInput::make('legal_name')
                            ->label('Razón social')
                            ->placeholder('Escribe la razón social de la empresa')
                            ->required()
                            ->maxLength(255)
                            ->rules(fn (Get $get): array => [
                                function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $selectedType = $get('legal_entity_type');
                                    $legalEntityType = \is_string($selectedType)
                                        ? CompanyLegalEntityType::tryFrom($selectedType)
                                        : null;
                                    $completeLegalName = $legalEntityType?->appendTo((string) $value) ?? (string) $value;

                                    if (Str::length($completeLegalName) > 255) {
                                        $fail('La razón social y el tipo societario no pueden superar 255 caracteres en conjunto.');
                                    }
                                },
                            ])
                            ->live(debounce: 250)
                            ->afterStateUpdated(function (
                                Set $set,
                                Get $get,
                                ?string $state,
                                CompanyCodeGenerator $codeGenerator,
                            ): void {
                                if (! filled($state)) {
                                    $set('company_code', '');

                                    return;
                                }

                                $selectedType = $get('legal_entity_type');
                                $legalEntityType = \is_string($selectedType)
                                    ? CompanyLegalEntityType::tryFrom($selectedType)
                                    : null;
                                $legalName = $legalEntityType?->appendTo($state) ?? $state;

                                $set('company_code', $codeGenerator->baseCode($legalName));
                            })
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(function (?string $state, Get $get): ?string {
                                if ($state === null) {
                                    return null;
                                }

                                $selectedType = $get('legal_entity_type');
                                $legalEntityType = \is_string($selectedType)
                                    ? CompanyLegalEntityType::tryFrom($selectedType)
                                    : null;
                                $legalName = $legalEntityType?->appendTo($state) ?? $state;

                                return self::uppercaseState($legalName);
                            })
                            ->columnSpanFull(),
                        Select::make('legal_entity_type')
                            ->label('Tipo societario')
                            ->placeholder('Selecciona el tipo societario')
                            ->options(CompanyLegalEntityType::options())
                            ->nullable()
                            ->dehydrated(false)
                            ->live()
                            ->afterStateHydrated(function (Get $get, Set $set, mixed $state): void {
                                if (filled($state)) {
                                    return;
                                }

                                $set(
                                    'legal_entity_type',
                                    CompanyLegalEntityType::fromLegalName($get('legal_name'))?->value,
                                );
                            })
                            ->afterStateUpdated(function (
                                Set $set,
                                Get $get,
                                ?string $state,
                                CompanyCodeGenerator $codeGenerator,
                            ): void {
                                $legalName = $get('legal_name');

                                if (! filled($legalName)) {
                                    $set('company_code', '');

                                    return;
                                }

                                $legalEntityType = $state === null ? null : CompanyLegalEntityType::tryFrom($state);
                                $nameWithType = $legalEntityType?->appendTo($legalName) ?? $legalName;

                                $set('company_code', $codeGenerator->baseCode($nameWithType));
                            })
                            ->columnSpan(['default' => 'full', 'md' => 1]),
                        ToggleButtons::make('is_active')
                            ->label('Estado de la empresa')
                            ->boolean('Activa', 'De baja')
                            ->inline()
                            ->fullWidth()
                            ->default(true)
                            ->columnSpan(['default' => 'full', 'md' => 1]),
                    ]),
                Section::make('Domicilio y contacto')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->columns(1)
                    ->schema([
                        Textarea::make('fiscal_address')
                            ->label('Domicilio fiscal')
                            ->placeholder('Dirección registrada para fines fiscales')
                            ->rows(2)
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        Textarea::make('local_address')
                            ->label('Dirección del local alquilado')
                            ->placeholder('Dirección del establecimiento alquilado')
                            ->rows(2)
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                        TextInput::make('email')
                            ->label('Correo')
                            ->placeholder('Correo de contacto de la empresa')
                            ->email()
                            ->default(null),
                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->placeholder('Teléfono de contacto')
                            ->tel()
                            ->default(null)
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                    ]),
                Hidden::make('logo_path')
                    ->default(null),
                Hidden::make('primary_color')
                    ->default(null),
                Hidden::make('secondary_color')
                    ->default(null),
                Section::make('Personal y responsables')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
                                TextInput::make('general_manager')
                                    ->label('Gerente general')
                                    ->placeholder('Ingresa el nombre del gerente general')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('general_manager_title')
                                    ->label('Cargo')
                                    ->placeholder('Ingresa el cargo')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('employee_count')
                                    ->label('Número de trabajadores')
                                    ->placeholder('Ingresa la cantidad de trabajadores')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->nullable(),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
                                TextInput::make('sales_contact')
                                    ->label('Encargado de ventas')
                                    ->placeholder('Nombre del encargado')
                                    ->maxLength(255)
                                    ->default(null)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('sales_contact_dni')
                                    ->label('DNI')
                                    ->placeholder('Ingresa los 8 dígitos')
                                    ->inputMode('numeric')
                                    ->maxLength(8)
                                    ->nullable()
                                    ->rules(['nullable', 'regex:/\A[0-9]{8}\z/'])
                                    ->validationMessages([
                                        'regex' => 'El DNI del encargado de ventas debe tener exactamente 8 dígitos.',
                                    ]),
                                DatePicker::make('sales_contact_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->nullable(),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
                                TextInput::make('warehouse_contact')
                                    ->label('Encargado del almacén')
                                    ->placeholder('Ingresa el nombre del encargado')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('warehouse_contact_dni')
                                    ->label('DNI')
                                    ->placeholder('Ingresa los 8 dígitos')
                                    ->inputMode('numeric')
                                    ->maxLength(8)
                                    ->nullable()
                                    ->rules(['nullable', 'regex:/\A[0-9]{8}\z/'])
                                    ->validationMessages([
                                        'regex' => 'El DNI del encargado del almacén debe tener exactamente 8 dígitos.',
                                    ]),
                                DatePicker::make('warehouse_contact_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->nullable(),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
                                TextInput::make('warehouse_manager')
                                    ->label('Jefe de almacén')
                                    ->placeholder('Ingresa el nombre del jefe')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('warehouse_manager_dni')
                                    ->label('DNI')
                                    ->placeholder('Ingresa los 8 dígitos')
                                    ->inputMode('numeric')
                                    ->maxLength(8)
                                    ->nullable()
                                    ->rules(['nullable', 'regex:/\A[0-9]{8}\z/'])
                                    ->validationMessages([
                                        'regex' => 'El DNI del jefe de almacén debe tener exactamente 8 dígitos.',
                                    ]),
                                DatePicker::make('warehouse_manager_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->nullable(),
                            ]),
                    ]),
                Section::make('Actividad y facturación')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('activity_number')
                            ->label('Actividad')
                            ->options(self::activityOptions())
                            ->placeholder('Selecciona el número de actividad')
                            ->multiple()
                            ->searchable()
                            ->live()
                            ->nullable()
                            ->stateCast(new ActivityNumbersStateCast)
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::serializeActivityNumbers($state))
                            ->afterStateUpdated(function (mixed $state, Set $set): void {
                                $set('activity_detail', self::activityDetail($state));
                            }),
                        DatePicker::make('invoice_start_date')
                            ->label('Fecha de inicio de facturación')
                            ->nullable()
                            ->columnSpan(['default' => 'full', 'md' => 1]),
                        Textarea::make('activity_detail')
                            ->label('Detalle de la actividad')
                            ->rows(2)
                            ->autosize()
                            ->nullable()
                            ->disabled()
                            ->saved()
                            ->extraAttributes(['class' => 'company-form__read-only-field'])
                            ->extraInputAttributes(['class' => 'company-form__read-only-input'])
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                $set('activity_detail', self::activityDetail($get('activity_number')));
                            })
                            ->dehydrateStateUsing(fn (mixed $state, Get $get): ?string => self::activityDetail($get('activity_number'))),
                        Textarea::make('observation')
                            ->label('Observación')
                            ->placeholder('Añade una observación')
                            ->rows(3)
                            ->nullable()
                            ->extraInputAttributes(self::uppercaseInputAttributes())
                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                    ]),
                Section::make('Resultado de consulta RUC')
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->columnSpanFull()
                    ->columns(2)
                    ->visible(fn (Get $get): bool => filled($get('api_ruc_main_result'))
                        || filled($get('api_ruc_establishments_result'))
                        || filled($get('api_ruc_representatives_result')))
                    ->schema([
                        Textarea::make('api_ruc_main_result')
                            ->label('Datos principales SUNAT')
                            ->rows(8)
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                self::restoreRucResult($get('tax_id'), 'api_ruc_main_result', $state, $set);
                            })
                            ->visible(fn (Get $get): bool => filled($get('api_ruc_main_result')))
                            ->columnSpanFull(),
                        Textarea::make('api_ruc_establishments_result')
                            ->label('Actividades económicas y establecimientos')
                            ->rows(6)
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                self::restoreRucResult($get('tax_id'), 'api_ruc_establishments_result', $state, $set);
                            })
                            ->visible(fn (Get $get): bool => filled($get('api_ruc_establishments_result'))),
                        Textarea::make('api_ruc_representatives_result')
                            ->label('Representantes legales')
                            ->rows(6)
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                self::restoreRucResult($get('tax_id'), 'api_ruc_representatives_result', $state, $set);
                            })
                            ->visible(fn (Get $get): bool => filled($get('api_ruc_representatives_result'))),
                    ]),
            ]);
    }

    private static function visualIdentityFields(): array
    {
        return [
            FileUpload::make('logo_path')
                ->label('Logotipo de la empresa')
                ->placeholder('Arrastra el logotipo aquí o selecciona un archivo')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->disk('public')
                ->directory('company-logos')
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
                ->saveUploadedFileUsing(function (
                    TemporaryUploadedFile $file,
                    CompanyLogoProcessor $processor,
                ): string {
                    $imageContents = file_get_contents($file->getRealPath());

                    if ($imageContents === false) {
                        throw new RuntimeException('No se pudo leer el logotipo cargado.');
                    }

                    return $processor->storeWebp($imageContents);
                })
                ->afterStateUpdated(function (
                    Set $set,
                    mixed $state,
                    CompanyLogoProcessor $processor,
                ): void {
                    if (! $state instanceof TemporaryUploadedFile) {
                        return;
                    }

                    $imageContents = file_get_contents($state->getRealPath());

                    if ($imageContents === false) {
                        throw new RuntimeException('No se pudo leer el logotipo cargado.');
                    }

                    $suggestedColors = $processor->suggestColors($imageContents);
                    $set('primary_color', $suggestedColors['primary']);
                    $set('secondary_color', $suggestedColors['secondary']);
                })
                ->default(null)
                ->columnSpanFull(),
            ColorPicker::make('primary_color')
                ->label('Color principal')
                ->placeholder('Código HEX')
                ->hex()
                ->nullable()
                ->regex('/^#[A-Fa-f0-9]{6}$/D')
                ->extraAttributes(['class' => 'company-form__color-field'])
                ->extraInputAttributes(self::uppercaseInputAttributes())
                ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                ->default(null),
            ColorPicker::make('secondary_color')
                ->label('Color secundario')
                ->placeholder('Código HEX')
                ->hex()
                ->nullable()
                ->regex('/^#[A-Fa-f0-9]{6}$/D')
                ->extraAttributes(['class' => 'company-form__color-field'])
                ->extraInputAttributes(self::uppercaseInputAttributes())
                ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                ->default(null),
        ];
    }

    private static function canQueryApi(): bool
    {
        return self::canManageSensitiveData();
    }

    /**
     * @return array<int, string>
     */
    private static function activityOptions(): array
    {
        return CompanyActivityCatalog::options();
    }

    private static function activityNumbers(mixed $activityNumber): array
    {
        return CompanyActivityCatalog::numbers($activityNumber);
    }

    private static function serializeActivityNumbers(mixed $activityNumbers): ?string
    {
        return CompanyActivityCatalog::serialize($activityNumbers);
    }

    private static function activityDetail(mixed $activityNumber): ?string
    {
        return CompanyActivityCatalog::detail($activityNumber);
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

    private static function cacheRucResults(
        string $ruc,
        string $mainResult,
        string $establishmentsResult,
        string $representativesResult,
    ): void {
        session()->put(self::rucSessionKey($ruc), [
            'api_ruc_main_result' => $mainResult,
            'api_ruc_establishments_result' => $establishmentsResult,
            'api_ruc_representatives_result' => $representativesResult,
        ]);
    }

    private static function restoreRucResult(mixed $ruc, string $fieldName, mixed $state, Set $set): void
    {
        if (filled($state) || ! self::canQueryApi() || ! is_string($ruc) || preg_match('/\A[0-9]{11}\z/', $ruc) !== 1) {
            return;
        }

        $cachedResult = session()->get(self::rucSessionKey($ruc));
        $value = is_array($cachedResult) ? ($cachedResult[$fieldName] ?? null) : null;

        if (is_string($value) && $value !== '') {
            $set($fieldName, $value);
        }
    }

    private static function rucSessionKey(string $ruc): string
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return "api-peru.ruc.{$user->getKey()}.{$ruc}";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatApiPeruData(array $data): string
    {
        $lines = [];

        foreach ($data as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            $label = self::API_FIELD_LABELS[$key] ?? Str::headline($key);
            $lines[] = "{$label}: ".self::formatApiPeruValue($value);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private static function formatApiPeruRecords(array $records, string $label, string $emptyMessage): string
    {
        if ($records === []) {
            return $emptyMessage;
        }

        $formattedRecords = [];

        foreach ($records as $index => $record) {
            $formattedRecords[] = $label.' '.($index + 1)."\n".self::formatApiPeruData($record);
        }

        return implode("\n\n", $formattedRecords);
    }

    private static function formatApiPeruValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_array($value)) {
            $values = array_map(self::formatApiPeruValue(...), $value);
            $values = array_values(array_filter($values, fn (string $item): bool => $item !== 'No disponible'));

            return $values === [] ? 'No disponible' : implode(' · ', $values);
        }

        if (! is_scalar($value)) {
            return 'No disponible';
        }

        $formattedValue = trim((string) $value);

        return $formattedValue !== '' ? $formattedValue : 'No disponible';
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
