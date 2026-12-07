<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Services\CompanyCodeGenerator;
use App\Services\CompanyLogoProcessor;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación y estado')
                    ->columns(2)
                    ->schema([
                        TextInput::make('legal_name')
                            ->label('Razón social')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (
                                Set $set,
                                ?string $state,
                                CompanyCodeGenerator $codeGenerator,
                            ): void {
                                $set('company_code', $state === null ? '' : $codeGenerator->baseCode($state));
                            })
                            ->columnSpanFull(),
                        TextInput::make('company_code')
                            ->label('ID de empresa')
                            ->readOnly()
                            ->dehydrated()
                            ->maxLength(30)
                            ->helperText('Se genera con las iniciales. Si la sigla ya existe, se añade un número.')
                            ->default(null),
                        TextInput::make('tax_id')
                            ->label('RUC')
                            ->maxLength(20)
                            ->default(null),
                        Select::make('is_active')
                            ->label('Estado')
                            ->boolean(trueLabel: 'Activo', falseLabel: 'De baja')
                            ->default(true)
                            ->required(),
                    ]),
                Section::make('Domicilio y contacto')
                    ->columns(2)
                    ->schema([
                        Textarea::make('fiscal_address')
                            ->label('Domicilio fiscal')
                            ->rows(3)
                            ->default(null),
                        Textarea::make('local_address')
                            ->label('Dirección del local alquilado')
                            ->rows(3)
                            ->default(null),
                        TextInput::make('email')
                            ->label('Correo')
                            ->email()
                            ->default(null),
                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->default(null),
                        TextInput::make('sales_contact')
                            ->label('Encargado de ventas')
                            ->maxLength(255)
                            ->default(null),
                    ]),
                Section::make('Identidad visual')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Logotipo')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->disk('public')
                            ->directory('company-logos')
                            ->helperText('Se optimiza y guarda como WebP. Al cargarlo se sugieren los colores del logotipo.')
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
                            ->hex()
                            ->nullable()
                            ->regex('/^#[A-Fa-f0-9]{6}$/D')
                            ->helperText('Puedes escribir un valor hexadecimal o ajustar la sugerencia del logotipo.')
                            ->default(null),
                        ColorPicker::make('secondary_color')
                            ->label('Color secundario')
                            ->hex()
                            ->nullable()
                            ->regex('/^#[A-Fa-f0-9]{6}$/D')
                            ->helperText('Puedes escribir un valor hexadecimal o ajustar la sugerencia del logotipo.')
                            ->default(null),
                    ]),
            ]);
    }
}
