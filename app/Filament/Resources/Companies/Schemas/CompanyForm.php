<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Exceptions\MigoApiException;
use App\Models\Company;
use App\Models\CompanyRucLookup;
use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use App\Services\CompanyActivityCatalog;
use App\Services\CompanyCodeGenerator;
use App\Services\CompanyLegalEntityType;
use App\Services\CompanyLogoProcessor;
use App\Services\MigoApiClient;
use App\Services\RucLookupSynchronizer;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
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
                                    ->afterStateHydrated(function (
                                        mixed $state,
                                        Get $get,
                                        Set $set,
                                        CompanyCodeGenerator $codeGenerator,
                                    ): void {
                                        self::restoreRucData($state, $get, $set, $codeGenerator);
                                    })
                                    ->suffixAction(
                                        Action::make('lookupRuc')
                                            ->label('Buscar datos del RUC')
                                            ->icon(Heroicon::OutlinedMagnifyingGlass)
                                            ->tooltip('Buscar datos del RUC')
                                            ->modalHeading('Buscar datos del RUC')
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
                                                        : 'system')
                                                    ->live()
                                                    ->required(),
                                                TextInput::make('admin_password')
                                                    ->label('Contraseña de administrador')
                                                    ->placeholder('Ingresa tu contraseña')
                                                    ->password()
                                                    ->autocomplete('current-password')
                                                    ->visible(fn (Get $get): bool => in_array(
                                                        $get('source'),
                                                        ['migo', 'api'],
                                                        true,
                                                    ))
                                                    ->required(fn (Get $get): bool => in_array(
                                                        $get('source'),
                                                        ['migo', 'api'],
                                                        true,
                                                    )),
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
                                                MigoApiClient $migoApiClient,
                                                CompanyCodeGenerator $codeGenerator,
                                                RucLookupSynchronizer $rucLookupSynchronizer,
                                            ): void {
                                                self::authorizeApiQuery();
                                                Validator::make(
                                                    ['ruc' => $schemaGet('tax_id')],
                                                    ['ruc' => ['required', 'digits:11']],
                                                )->validate();

                                                $ruc = (string) $schemaGet('tax_id');
                                                $replaceExistingData = (bool) ($data['replace_existing_data'] ?? false);
                                                $source = $data['source'] ?? 'system';

                                                if ($source === 'system') {
                                                    $existingCompany = Company::query()
                                                        ->where('tax_id', $ruc)
                                                        ->first();

                                                    if ($existingCompany instanceof Company) {
                                                        $rucLookupSynchronizer->sync($existingCompany);
                                                    }
                                                }

                                                $lookup = CompanyRucLookup::query()
                                                    ->where('tax_id', $ruc)
                                                    ->first();
                                                $fromCache = $lookup instanceof CompanyRucLookup;

                                                if ($source === 'system' && ! $fromCache) {
                                                    Notification::make()
                                                        ->warning()
                                                        ->title('Datos no disponibles')
                                                        ->body('Este RUC no tiene datos guardados. Selecciona API Perú para consultar el registro.')
                                                        ->send();

                                                    return;
                                                }

                                                if (
                                                    in_array($source, ['migo', 'api'], true)
                                                    && ! self::confirmApiPassword($data['admin_password'] ?? null)
                                                ) {
                                                    return;
                                                }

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

                                                    $activitiesError = null;

                                                    try {
                                                        $activities = $migoApiClient->lookupRucActivities($ruc);
                                                    } catch (MigoApiException $exception) {
                                                        $activities = [];
                                                        $activitiesError = $exception->getMessage();
                                                    }

                                                    $rucData['actividades_economicas'] = $activities;

                                                    try {
                                                        $representatives = $migoApiClient->lookupRucRepresentatives($ruc);
                                                        $representativesError = null;
                                                    } catch (MigoApiException $exception) {
                                                        $representatives = [];
                                                        $representativesError = $exception->getMessage();
                                                    }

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
                                                        $representativesError = null;
                                                    } catch (ApiPeruException $exception) {
                                                        $representatives = [];
                                                        $representativesError = $exception->getMessage();
                                                    }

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

                                                $rucData = $lookup->main_data;
                                                $representatives = $lookup->representatives;
                                                $representativesError = $lookup->representatives_error;

                                                self::applyRucDataToForm(
                                                    $rucData,
                                                    $representatives,
                                                    $replaceExistingData,
                                                    $schemaGet,
                                                    $schemaSet,
                                                    $codeGenerator,
                                                );

                                                $supplementaryErrors = array_filter([
                                                    $activitiesError ?? null,
                                                    $representativesError === null ? null : 'representantes legales',
                                                ]);

                                                $notification = Notification::make()
                                                    ->title('Datos del RUC cargados')
                                                    ->body($supplementaryErrors === []
                                                        ? ($fromCache
                                                            ? 'Los datos del sistema se cargaron sin realizar consultas.'
                                                            : 'Los datos se guardaron en el sistema.')
                                                        : 'La ficha principal está disponible. No se pudieron consultar: '.implode(' y ', $supplementaryErrors).'.');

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
                            ->label('Nombre o razón social')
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
                        Grid::make(['default' => 1, 'md' => 2])
                            ->columnSpanFull()
                            ->schema([
                                ToggleButtons::make('is_active')
                                    ->label('Estado de la empresa')
                                    ->boolean('Activa', 'De baja')
                                    ->inline()
                                    ->fullWidth()
                                    ->default(true),
                                TextInput::make('sunat_ubigeo')
                                    ->label('Ubigeo SUNAT')
                                    ->placeholder('Código de ubigeo'),
                            ]),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('registry_status')
                                    ->label('Estado del contribuyente')
                                    ->placeholder('Ingresa el estado del contribuyente'),
                                TextInput::make('tax_condition')
                                    ->label('Condición del contribuyente')
                                    ->placeholder('Ingresa la condición del contribuyente'),
                            ]),
                    ]),
                Section::make('Domicilio y contacto')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->columns(1)
                    ->schema([
                        Textarea::make('fiscal_address')
                            ->label('Dirección completa')
                            ->placeholder('Dirección registrada en SUNAT')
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
                Section::make('Representantes y responsables')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Placeholder::make('representatives_heading')
                            ->hiddenLabel()
                            ->content('Representantes legales')
                            ->extraAttributes(['class' => 'company-form__subheading'])
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'md' => 5])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__representatives-group',
                            ])
                            ->schema([
                                Repeater::make('ruc_representatives')
                                    ->label('Representantes legales')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextInput::make('numero_de_documento')
                                            ->label('DNI')
                                            ->placeholder('DNI de 8 dígitos')
                                            ->columnSpan(1),
                                        TextInput::make('nombre')
                                            ->label('Nombre')
                                            ->placeholder('Nombre completo')
                                            ->columnSpan(1),
                                        TextInput::make('cargo')
                                            ->label('Cargo')
                                            ->placeholder('Cargo del representante')
                                            ->columnSpan(1),
                                        DatePicker::make('fecha_desde')
                                            ->label('Vigente desde')
                                            ->placeholder('Selecciona la fecha')
                                            ->columnSpan(1),
                                    ])
                                    ->columns(4)
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->visible(fn (Get $get): bool => filled($get('ruc_representatives')))
                                    ->extraAttributes([
                                        'class' => 'company-form__sunat-repeater company-form__representatives-repeater',
                                    ])
                                    ->columnSpan(4),
                                TextInput::make('employee_count')
                                    ->label('Número de trabajadores')
                                    ->placeholder('Ingresa la cantidad de trabajadores')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->nullable()
                                    ->columnSpan(1),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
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
                                TextInput::make('sales_contact')
                                    ->label('Encargado de ventas')
                                    ->placeholder('Nombre del encargado')
                                    ->maxLength(255)
                                    ->default(null)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                DatePicker::make('sales_contact_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->placeholder('Selecciona la fecha de ingreso')
                                    ->nullable(),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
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
                                TextInput::make('warehouse_contact')
                                    ->label('Encargado del almacén')
                                    ->placeholder('Ingresa el nombre del encargado')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                DatePicker::make('warehouse_contact_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->placeholder('Selecciona la fecha de ingreso')
                                    ->nullable(),
                            ]),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'company-form__responsibility-row',
                            ])
                            ->schema([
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
                                TextInput::make('warehouse_manager')
                                    ->label('Jefe de almacén')
                                    ->placeholder('Ingresa el nombre del jefe')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                DatePicker::make('warehouse_manager_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->placeholder('Selecciona la fecha de ingreso')
                                    ->nullable(),
                            ]),
                    ]),
                Section::make('Actividad y facturación')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Placeholder::make('company_activity_heading')
                            ->hiddenLabel()
                            ->content('Actividad de la empresa')
                            ->extraAttributes(['class' => 'company-form__subheading'])
                            ->columnSpanFull(),
                        Grid::make(['default' => 1, 'md' => 3])
                            ->columnSpanFull()
                            ->schema([
                                Select::make('primary_activity_number')
                                    ->label('Actividad principal')
                                    ->options(self::activityOptions())
                                    ->placeholder('Selecciona la actividad principal')
                                    ->searchable()
                                    ->live()
                                    ->nullable()
                                    ->extraAttributes(['class' => 'company-form__primary-activity'])
                                    ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                        $secondaryNumbers = array_values(array_filter(
                                            self::activityNumbers($get('activity_number')),
                                            fn (string $number): bool => $number !== $state,
                                        ));

                                        $set('activity_number', $secondaryNumbers);
                                        $set('activity_detail', self::activityDetail($secondaryNumbers, $state));
                                    }),
                                Select::make('activity_number')
                                    ->label('Actividades secundarias')
                                    ->options(fn (Get $get): array => array_diff_key(
                                        self::activityOptions(),
                                        array_flip(array_filter([$get('primary_activity_number')])),
                                    ))
                                    ->placeholder('Selecciona las actividades secundarias')
                                    ->multiple()
                                    ->searchable()
                                    ->live()
                                    ->nullable()
                                    ->extraAttributes(['class' => 'company-form__secondary-activity'])
                                    ->stateCast(new ActivityNumbersStateCast)
                                    ->dehydrateStateUsing(fn (mixed $state): ?string => self::serializeActivityNumbers($state))
                                    ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                        if (filled($get('primary_activity_number'))) {
                                            return;
                                        }

                                        $activityNumbers = self::activityNumbers($state);

                                        if ($activityNumbers === []) {
                                            return;
                                        }

                                        $primaryActivityNumber = array_shift($activityNumbers);
                                        $set('primary_activity_number', $primaryActivityNumber);
                                        $set('activity_number', $activityNumbers);

                                        if (! filled($get('activity_detail'))) {
                                            $set('activity_detail', self::activityDetail($activityNumbers, $primaryActivityNumber));
                                        }
                                    })
                                    ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                                        $set('activity_detail', self::activityDetail($state, $get('primary_activity_number')));
                                    }),
                                DatePicker::make('invoice_start_date')
                                    ->label('Fecha de inicio de facturación')
                                    ->placeholder('Selecciona la fecha de inicio')
                                    ->nullable(),
                            ]),
                        Grid::make(['default' => 1, 'md' => 2])
                            ->columnSpanFull()
                            ->schema([
                                Textarea::make('activity_detail')
                                    ->label('Detalle de la actividad')
                                    ->placeholder('Describe la actividad de la empresa')
                                    ->rows(2)
                                    ->autosize()
                                    ->nullable()
                                    ->extraAttributes(['class' => 'company-form__activity-detail']),
                                Textarea::make('observation')
                                    ->label('Observación')
                                    ->placeholder('Añade una observación')
                                    ->rows(3)
                                    ->nullable()
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                            ]),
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
                ->imageEditor()
                ->imageEditorViewportWidth(600)
                ->imageEditorViewportHeight(200)
                ->imageEditorAspectRatioOptions([null, '16:9', '4:3', '3:2', '1:1'])
                ->imageEditorEmptyFillColor('#FFFFFF')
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

                    return $processor->storeWebp(
                        $imageContents,
                        'company-logos',
                        $file->getClientOriginalName(),
                    );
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
                ->belowContent(
                    Action::make('swapColors')
                        ->label('Intercambiar colores')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->color('gray')
                        ->action(function (Get $get, Set $set): void {
                            $primaryColor = $get('primary_color');
                            $set('primary_color', $get('secondary_color'));
                            $set('secondary_color', $primaryColor);
                        }),
                )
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

    private static function activityDetail(mixed $activityNumber, mixed $primaryActivityNumber = null): ?string
    {
        return CompanyActivityCatalog::detail($activityNumber, $primaryActivityNumber);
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

    /**
     * @param  array<string, mixed>  $rucData
     * @param  list<array<string, mixed>>  $representatives
     */
    private static function applyRucDataToForm(
        array $rucData,
        array $representatives,
        bool $replaceExistingData,
        Get $get,
        Set $set,
        CompanyCodeGenerator $codeGenerator,
    ): void {
        $companyData = is_array($rucData['company_record'] ?? null)
            ? $rucData['company_record']
            : null;

        if ($companyData !== null) {
            self::applyCompanyRecordToForm(
                $companyData,
                $replaceExistingData,
                $get,
                $set,
            );
        }

        $legalName = is_string($rucData['nombre_o_razon_social'] ?? null)
            ? trim($rucData['nombre_o_razon_social'])
            : '';

        if ($legalName !== '' && (! filled($get('legal_name')) || $replaceExistingData)) {
            $entityType = CompanyLegalEntityType::fromLegalName($legalName);
            $set('legal_name', CompanyLegalEntityType::withoutSuffix($legalName));
            $set('legal_entity_type', $entityType?->value);
            $set('company_code', $codeGenerator->baseCode($legalName));
        }

        $fiscalAddress = $rucData['direccion_completa'] ?? $rucData['direccion'] ?? null;

        if (
            is_string($fiscalAddress)
            && trim($fiscalAddress) !== ''
            && (! filled($get('fiscal_address')) || $replaceExistingData)
        ) {
            $set('fiscal_address', $fiscalAddress);
        }

        $registryStatus = $rucData['estado'] ?? null;

        if (
            $companyData === null
            && is_string($registryStatus)
            && trim($registryStatus) !== ''
        ) {
            $set('registry_status', Str::upper(Str::squish($registryStatus)));
            $set('is_active', Str::upper(Str::squish($registryStatus)) === 'ACTIVO');
        }

        $taxCondition = $rucData['condicion'] ?? null;

        if (
            $companyData === null
            && is_string($taxCondition)
            && trim($taxCondition) !== ''
        ) {
            $set('tax_condition', Str::upper(Str::squish($taxCondition)));
        }

        $sunatUbigeo = $rucData['ubigeo_sunat'] ?? null;
        $sunatUbigeo13 = $rucData['ubigeo'] ?? null;
        $isGoodTaxpayer = $rucData['es_buen_contribuyente'] ?? null;

        if (
            $companyData === null
            && is_string($sunatUbigeo)
            && trim($sunatUbigeo) !== ''
        ) {
            $set('sunat_ubigeo', Str::squish($sunatUbigeo));
        }

        if (is_string($sunatUbigeo13) && trim($sunatUbigeo13) !== '') {
            $set('sunat_ubigeo_13', Str::squish($sunatUbigeo13));
        }

        if (is_string($isGoodTaxpayer) && trim($isGoodTaxpayer) !== '') {
            $set('is_good_taxpayer', Str::upper(Str::squish($isGoodTaxpayer)));
        }

        $activities = $rucData['actividades_economicas'] ?? null;
        $employeeCount = is_array($activities)
            ? ($activities['numero_trabajadores'] ?? null)
            : null;

        if (
            is_numeric($employeeCount)
            && (int) $employeeCount >= 0
            && (! filled($get('employee_count')) || $replaceExistingData)
        ) {
            $set('employee_count', (int) $employeeCount);
        }

        if ($companyData === null) {
            $normalizedRepresentatives = self::normalizeRepresentatives($representatives);

            $set('ruc_representatives', $normalizedRepresentatives);
        }

        $activityDescriptions = self::activityDescriptions($rucData);
        $activityNumbers = CompanyActivityCatalog::numbersForDescriptions($activityDescriptions);

        if (
            $activityNumbers !== []
            && (! filled($get('primary_activity_number')) || $replaceExistingData)
        ) {
            $primaryActivityNumber = array_shift($activityNumbers);
            $set('primary_activity_number', $primaryActivityNumber);
            $set('activity_number', $activityNumbers);
            $set('activity_detail', CompanyActivityCatalog::detail($activityNumbers, $primaryActivityNumber));
        }
    }

    /**
     * @param  array<string, mixed>  $companyData
     */
    private static function applyCompanyRecordToForm(
        array $companyData,
        bool $replaceExistingData,
        Get $get,
        Set $set,
    ): void {
        $legalName = is_string($companyData['legal_name'] ?? null)
            ? trim($companyData['legal_name'])
            : '';

        if ($legalName !== '' && (! filled($get('legal_name')) || $replaceExistingData)) {
            $entityType = CompanyLegalEntityType::fromLegalName($legalName);
            $set('legal_name', CompanyLegalEntityType::withoutSuffix($legalName));
            $set('legal_entity_type', $entityType?->value);
        }

        self::setRecordField($get, $set, 'company_code', $companyData['company_code'] ?? null, true);
        $isActive = $companyData['is_active'] ?? null;
        $isActiveState = is_bool($isActive) ? ($isActive ? '1' : '0') : $isActive;
        self::setRecordField($get, $set, 'is_active', $isActiveState, true);
        self::setRecordField($get, $set, 'registry_status', $companyData['registry_status'] ?? null, true);
        self::setRecordField($get, $set, 'tax_condition', $companyData['tax_condition'] ?? null, true);
        self::setRecordField($get, $set, 'sunat_ubigeo', $companyData['sunat_ubigeo'] ?? null, true);
        self::setRecordField(
            $get,
            $set,
            'fiscal_address',
            $companyData['fiscal_address'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'local_address',
            $companyData['local_address'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField($get, $set, 'email', $companyData['email'] ?? null, $replaceExistingData);
        self::setRecordField($get, $set, 'phone', $companyData['phone'] ?? null, $replaceExistingData);
        self::setRecordField(
            $get,
            $set,
            'logo_path',
            $companyData['logo_path'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'primary_color',
            $companyData['primary_color'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'secondary_color',
            $companyData['secondary_color'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'ruc_representatives',
            self::normalizeRepresentatives($companyData['ruc_representatives'] ?? []),
            true,
        );
        self::setRecordField(
            $get,
            $set,
            'employee_count',
            $companyData['employee_count'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'sales_contact_dni',
            $companyData['sales_contact_dni'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'sales_contact',
            $companyData['sales_contact'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'sales_contact_hired_at',
            $companyData['sales_contact_hired_at'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'warehouse_contact_dni',
            $companyData['warehouse_contact_dni'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'warehouse_contact',
            $companyData['warehouse_contact'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'warehouse_contact_hired_at',
            $companyData['warehouse_contact_hired_at'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'warehouse_manager_dni',
            $companyData['warehouse_manager_dni'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'warehouse_manager',
            $companyData['warehouse_manager'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'warehouse_manager_hired_at',
            $companyData['warehouse_manager_hired_at'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'primary_activity_number',
            $companyData['primary_activity_number'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'activity_number',
            CompanyActivityCatalog::numbers($companyData['activity_number'] ?? null),
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'invoice_start_date',
            $companyData['invoice_start_date'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'activity_detail',
            $companyData['activity_detail'] ?? null,
            $replaceExistingData,
        );
        self::setRecordField(
            $get,
            $set,
            'observation',
            $companyData['observation'] ?? null,
            $replaceExistingData,
        );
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

    /**
     * @param  array<string, mixed>  $rucData
     * @return list<string>
     */
    private static function activityDescriptions(array $rucData): array
    {
        $activities = $rucData['actividades_economicas'] ?? [];

        if (is_array($activities)) {
            $descriptions = [
                $activities['actividad_economica_rev4_principal'] ?? null,
                $activities['actividad_economica_rev3_principal'] ?? null,
                $activities['actividad_economica_rev3_secundaria'] ?? null,
            ];
            $descriptions = array_values(array_unique(array_filter(
                $descriptions,
                fn (mixed $description): bool => is_string($description)
                    && trim($description) !== ''
                    && trim($description) !== '-',
            )));

            if ($descriptions !== []) {
                return $descriptions;
            }
        }

        return [];
    }

    /**
     * @param  list<array<string, mixed>>  $representatives
     * @return list<array<string, ?string>>
     */
    private static function normalizeRepresentatives(array $representatives): array
    {
        return array_map(
            fn (array $representative): array => [
                'tipo_de_documento' => self::normalizeSunatText($representative['tipo_de_documento'] ?? null),
                'numero_de_documento' => self::normalizeSunatText($representative['numero_de_documento'] ?? null),
                'nombre' => self::normalizeSunatText($representative['nombre'] ?? null),
                'cargo' => self::normalizeSunatText($representative['cargo'] ?? null),
                'fecha_desde' => self::normalizeSunatDate($representative['fecha_desde'] ?? null),
            ],
            $representatives,
        );
    }

    private static function normalizeSunatText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : Str::upper(Str::squish($text));
    }

    private static function normalizeSunatDate(mixed $value): ?string
    {
        $text = self::normalizeSunatText($value);

        if ($text === null) {
            return null;
        }

        foreach (['!d/m/Y', '!Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $text);
            $errors = \DateTimeImmutable::getLastErrors();

            if (
                $date instanceof \DateTimeImmutable
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ) {
                return $date->format('Y-m-d');
            }
        }

        return $text;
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

    private static function restoreRucData(
        mixed $ruc,
        Get $get,
        Set $set,
        CompanyCodeGenerator $codeGenerator,
    ): void {
        if (! is_string($ruc) || preg_match('/\A[0-9]{11}\z/', $ruc) !== 1) {
            return;
        }

        $lookup = CompanyRucLookup::query()
            ->where('tax_id', $ruc)
            ->first();

        if (! $lookup instanceof CompanyRucLookup) {
            return;
        }

        self::applyRucDataToForm(
            $lookup->main_data,
            $lookup->representatives,
            false,
            $get,
            $set,
            $codeGenerator,
        );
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
