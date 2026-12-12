<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use App\Services\CompanyCodeGenerator;
use App\Services\CompanyLegalEntityType;
use App\Services\CompanyLogoProcessor;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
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

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Datos de la empresa')
                            ->description('Identificación, domicilio y medios de contacto.')
                            ->icon(Heroicon::OutlinedBuildingOffice)
                            ->columns(['default' => 1, 'md' => 4])
                            ->columnSpan(['default' => 'full', 'xl' => 2])
                            ->schema([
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
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                TextInput::make('company_code')
                                    ->label('ID de empresa')
                                    ->placeholder('Automático')
                                    ->readOnly()
                                    ->dehydrated()
                                    ->maxLength(30)
                                    ->helperText(fn (string $operation): ?string => $operation === 'create'
                                        ? 'Se forma con las iniciales y omite la forma societaria.'
                                        : null)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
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
                                    ->extraInputAttributes([
                                        ...self::uppercaseInputAttributes(),
                                        'x-on:input' => '$dispatch(\'company-tax-id-input\', { value: $el.value })',
                                    ])
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                                    ->helperText(fn (Get $get): HtmlString => self::taxIdFeedback($get('tax_id')))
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
                                                        ? 'Revisa los datos principales, actividades y representantes antes de guardar la empresa.'
                                                        : 'La ficha principal está disponible. No se pudieron consultar: '.implode(' y ', $supplementaryErrors).'. Revisa el detalle mostrado en el formulario.');

                                                if ($supplementaryErrors === []) {
                                                    $notification->success();
                                                } else {
                                                    $notification->warning();
                                                }

                                                $notification->send();
                                            }),
                                    ),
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
                                    ->helperText(fn (string $operation): ?string => $operation === 'create'
                                        ? 'Se guardará junto a la razón social y no se incluirá en el ID.'
                                        : null)
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                ToggleButtons::make('is_active')
                                    ->label('Estado de la empresa')
                                    ->boolean('Activa', 'De baja')
                                    ->colors([
                                        1 => 'success',
                                        0 => 'gray',
                                    ])
                                    ->icons([])
                                    ->inline()
                                    ->default(true)
                                    ->helperText(fn (string $operation): ?string => $operation === 'create'
                                        ? 'Desactiva la empresa para suspender su acceso.'
                                        : null)
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                Grid::make(2)
                                    ->schema([
                                        Textarea::make('fiscal_address')
                                            ->label('Domicilio fiscal')
                                            ->placeholder('Dirección registrada para fines fiscales')
                                            ->rows(2)
                                            ->extraInputAttributes(self::uppercaseInputAttributes())
                                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                        Textarea::make('local_address')
                                            ->label('Dirección del local')
                                            ->placeholder('Dirección del establecimiento')
                                            ->rows(2)
                                            ->extraInputAttributes(self::uppercaseInputAttributes())
                                            ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                    ])
                                    ->columnSpanFull(),
                                TextInput::make('email')
                                    ->label('Correo')
                                    ->placeholder('Correo de contacto de la empresa')
                                    ->email()
                                    ->default(null)
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                TextInput::make('phone')
                                    ->label('Teléfono')
                                    ->placeholder('Teléfono de contacto')
                                    ->tel()
                                    ->default(null)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                                TextInput::make('sales_contact')
                                    ->label('Encargado de ventas')
                                    ->placeholder('Nombre del encargado')
                                    ->maxLength(255)
                                    ->default(null)
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state)),
                            ]),
                        Section::make('Identidad visual')
                            ->description('Carga el logotipo. ORBIT sugerirá dos colores que puedes ajustar.')
                            ->icon(Heroicon::OutlinedSwatch)
                            ->columns(1)
                            ->columnSpan(['default' => 'full', 'xl' => 1])
                            ->schema([
                                FileUpload::make('logo_path')
                                    ->label('Logotipo de la empresa')
                                    ->placeholder('Arrastra el logotipo aquí o selecciona un archivo')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(5120)
                                    ->disk('public')
                                    ->directory('company-logos')
                                    ->helperText('Formatos admitidos: PNG, JPG y WebP. Tamaño máximo: 5 MB.')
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
                                    ->default(null),
                                ColorPicker::make('primary_color')
                                    ->label('Color principal')
                                    ->placeholder('Código HEX')
                                    ->hex()
                                    ->nullable()
                                    ->regex('/^#[A-Fa-f0-9]{6}$/D')
                                    ->helperText(fn (string $operation): ?string => $operation === 'create'
                                        ? 'Tono principal detectado en el logotipo.'
                                        : null)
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
                                    ->helperText(fn (string $operation): ?string => $operation === 'create'
                                        ? 'Segundo tono detectado en el logotipo.'
                                        : null)
                                    ->extraAttributes(['class' => 'company-form__color-field'])
                                    ->extraInputAttributes(self::uppercaseInputAttributes())
                                    ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                                    ->default(null),
                            ]),
                    ]),
                Section::make('Resultado de consulta RUC')
                    ->description('La ficha principal, actividades y representantes se consultan al momento. Los datos se muestran para revisión y no se guardan automáticamente en la ficha de la empresa.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->visible(fn (Get $get): bool => filled($get('api_ruc_main_result'))
                        || filled($get('api_ruc_establishments_result'))
                        || filled($get('api_ruc_representatives_result')))
                    ->schema([
                        Textarea::make('api_ruc_main_result')
                            ->label('Datos principales SUNAT')
                            ->rows(8)
                            ->readOnly()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                self::restoreRucResult($get('tax_id'), 'api_ruc_main_result', $state, $set);
                            })
                            ->visible(fn (Get $get): bool => filled($get('api_ruc_main_result')))
                            ->columnSpanFull(),
                        Textarea::make('api_ruc_establishments_result')
                            ->label('Actividades económicas y establecimientos')
                            ->rows(6)
                            ->readOnly()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                self::restoreRucResult($get('tax_id'), 'api_ruc_establishments_result', $state, $set);
                            })
                            ->visible(fn (Get $get): bool => filled($get('api_ruc_establishments_result'))),
                        Textarea::make('api_ruc_representatives_result')
                            ->label('Representantes legales')
                            ->rows(6)
                            ->readOnly()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (mixed $state, Get $get, Set $set): void {
                                self::restoreRucResult($get('tax_id'), 'api_ruc_representatives_result', $state, $set);
                            })
                            ->visible(fn (Get $get): bool => filled($get('api_ruc_representatives_result'))),
                    ]),
            ]);
    }

    private static function canQueryApi(): bool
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

    private static function taxIdFeedback(mixed $taxId): HtmlString
    {
        $status = ! filled($taxId)
            ? 'empty'
            : (preg_match('/\A[0-9]{11}\z/', (string) $taxId) === 1 ? 'valid' : 'invalid');

        $markup = <<<'HTML'
            <span
                class="company-ruc-feedback"
                x-data="{ status: '__STATUS__', checkTimeout: null }"
                x-on:company-tax-id-input.window="
                    clearTimeout(checkTimeout);
                    if ($event.detail.value === '') {
                        status = 'empty';
                    } else {
                        status = 'checking';
                        checkTimeout = setTimeout(() => {
                            status = /^[0-9]{11}$/.test($event.detail.value) ? 'valid' : 'invalid';
                        }, 450);
                    }
                "
                role="status"
                aria-live="polite"
            >
                <span class="company-ruc-feedback__message company-ruc-feedback--empty" x-show="status === 'empty'">
                    <span class="company-ruc-feedback__mark" aria-hidden="true"></span>
                    El RUC debe contener 11 dígitos.
                </span>
                <span class="company-ruc-feedback__message company-ruc-feedback--checking" x-cloak x-show="status === 'checking'">
                    <span class="company-ruc-feedback__mark" aria-hidden="true"></span>
                    Revisando el formato…
                </span>
                <span class="company-ruc-feedback__message company-ruc-feedback--valid" x-cloak x-show="status === 'valid'">
                    <span class="company-ruc-feedback__mark" aria-hidden="true"></span>
                    Formato correcto: 11 dígitos.
                </span>
                <span class="company-ruc-feedback__message company-ruc-feedback--invalid" x-cloak x-show="status === 'invalid'">
                    <span class="company-ruc-feedback__mark" aria-hidden="true"></span>
                    Debe tener exactamente 11 dígitos numéricos.
                </span>
            </span>
            HTML;

        return new HtmlString(str_replace('__STATUS__', $status, $markup));
    }
}
