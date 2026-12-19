<?php

namespace App\Filament\Resources\MasterProducts\Schemas;

use App\Models\MasterProduct;
use App\Services\CompanyLogoProcessor;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class MasterProductForm
{
    private const array IMAGE_VALIDATION_RULES = [
        'image',
        'mimes:jpeg,png,webp',
        'max:5120',
        'dimensions:max_width=4096,max_height=4096',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Datos del producto')
                            ->icon(Heroicon::OutlinedArchiveBox)
                            ->columns(['default' => 1, 'md' => 2])
                            ->columnSpan(['default' => 'full', 'lg' => 2])
                            ->schema([
                                Select::make('type')
                                    ->label('Tipo de registro')
                                    ->options([
                                        'product' => 'Producto',
                                        'spare_part' => 'Repuesto',
                                    ])
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                                        if ($state !== 'product') {
                                            $set('spareParts', []);
                                        }
                                    })
                                    ->required(),
                                Select::make('rubro')
                                    ->label('Rubro')
                                    ->options(MasterProduct::RUBROS)
                                    ->default(MasterProduct::DEFAULT_RUBRO)
                                    ->required(),
                                TextInput::make('code')
                                    ->label('Código maestro')
                                    ->required(),
                                Textarea::make('description')
                                    ->label('Descripción')
                                    ->rows(3)
                                    ->required()
                                    ->columnSpanFull(),
                            ]),
                        Grid::make(['default' => 1])
                            ->columnSpan(['default' => 'full', 'lg' => 1])
                            ->schema([
                                Section::make('Imagen de referencia')
                                    ->icon(Heroicon::OutlinedPhoto)
                                    ->schema([
                                        FileUpload::make('image_path')
                                            ->label('Imagen del producto o repuesto')
                                            ->placeholder('Arrastra una imagen aquí o selecciona un archivo')
                                            ->image()
                                            ->rules(self::IMAGE_VALIDATION_RULES)
                                            ->imageEditor()
                                            ->imageEditorViewportWidth(600)
                                            ->imageEditorViewportHeight(600)
                                            ->imageEditorAspectRatioOptions([null, '1:1', '4:3', '3:2'])
                                            ->imageEditorEmptyFillColor('#FFFFFF')
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(5120)
                                            ->disk('public')
                                            ->directory('master-product-images')
                                            ->saveUploadedFileUsing(function (
                                                TemporaryUploadedFile $file,
                                                CompanyLogoProcessor $processor,
                                            ): string {
                                                $validator = Validator::make(
                                                    ['image_path' => $file],
                                                    ['image_path' => self::IMAGE_VALIDATION_RULES],
                                                );

                                                if ($validator->fails()) {
                                                    throw ValidationException::withMessages([
                                                        'data.image_path' => $validator->errors()->first('image_path'),
                                                    ]);
                                                }

                                                $imageContents = file_get_contents($file->getRealPath());

                                                if ($imageContents === false) {
                                                    throw new RuntimeException('No se pudo leer la imagen cargada.');
                                                }

                                                return $processor->storeWebp(
                                                    $imageContents,
                                                    'master-product-images',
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
                                                    throw new RuntimeException('No se pudo resolver la vista previa de la imagen.');
                                                }

                                                $urlParts = parse_url($uploadedFile['url']);

                                                if (
                                                    ! is_array($urlParts)
                                                    || ! is_string($urlParts['path'] ?? null)
                                                    || $urlParts['path'] === ''
                                                ) {
                                                    throw new RuntimeException('No se pudo resolver la vista previa de la imagen.');
                                                }

                                                $uploadedFile['url'] = $urlParts['path'];

                                                if (isset($urlParts['query'])) {
                                                    $uploadedFile['url'] .= '?'.$urlParts['query'];
                                                }

                                                return $uploadedFile;
                                            })
                                            ->default(null)
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Estado del producto')
                                    ->schema([
                                        Toggle::make('is_active')
                                            ->label('Activo')
                                            ->default(true)
                                            ->required(),
                                    ]),
                            ]),
                    ]),
                Section::make('Clasificación y medidas')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->schema([
                        TextInput::make('family')
                            ->label('Familia')
                            ->maxLength(255)
                            ->default(null),
                        TextInput::make('subfamily')
                            ->label('Subfamilia')
                            ->maxLength(255)
                            ->default(null),
                        TextInput::make('product_category')
                            ->label('Tipo de producto')
                            ->maxLength(255)
                            ->default(null),
                        TextInput::make('price_pen')
                            ->label('Precio en soles (PEN)')
                            ->numeric()
                            ->minValue(0)
                            ->default(null),
                        TextInput::make('unit_of_measure')
                            ->label('Unidad de medida')
                            ->default(null),
                        TextInput::make('unit_weight')
                            ->label('Peso unitario')
                            ->numeric()
                            ->default(null),
                    ]),
                Section::make('Repuestos asociados')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('spareParts')
                            ->label('Repuestos asociados')
                            ->relationship(
                                name: 'spareParts',
                                titleAttribute: 'description',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->where('type', 'spare_part')
                                    ->where('is_active', true),
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (Get $get): bool => $get('type') === 'product'),
            ]);
    }
}
