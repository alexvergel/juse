<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('legal_name')
                    ->label('Razón social')
                    ->required()
                    ->maxLength(255),
                TextInput::make('tax_id')
                    ->label('RUC')
                    ->maxLength(20)
                    ->default(null),
                Textarea::make('fiscal_address')
                    ->label('Domicilio fiscal')
                    ->default(null),
                TextInput::make('email')
                    ->label('Correo')
                    ->email()
                    ->default(null),
                TextInput::make('phone')
                    ->label('Teléfono')
                    ->tel()
                    ->default(null),
                FileUpload::make('logo_path')
                    ->label('Logotipo')
                    ->image()
                    ->disk('public')
                    ->directory('company-logos')
                    ->default(null),
                TextInput::make('primary_color')
                    ->label('Color principal')
                    ->maxLength(7)
                    ->default(null),
                TextInput::make('secondary_color')
                    ->label('Color secundario')
                    ->maxLength(7)
                    ->default(null),
                TextInput::make('quotation_layout')
                    ->label('Distribución de cotización')
                    ->default(null),
                TextInput::make('tax_rate')
                    ->label('IGV (%)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->default(18)
                    ->required(),
                TextInput::make('product_block_days')
                    ->label('Días de bloqueo por destinatario y producto')
                    ->integer()
                    ->minValue(1)
                    ->default(10)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Activa')
                    ->default(true)
                    ->required(),
            ]);
    }
}
