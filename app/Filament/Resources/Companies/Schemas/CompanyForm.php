<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Services\CompanyCodeGenerator;
use App\Services\CompanyLegalEntityType;
use App\Services\CompanyLogoProcessor;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class CompanyForm
{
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
                                    ->helperText(fn (Get $get): HtmlString => self::taxIdFeedback($get('tax_id'))),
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
            ]);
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
