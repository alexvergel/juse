<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación y estado')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('company_code')
                            ->label('ID de empresa'),
                        TextEntry::make('legal_name')
                            ->label('Razón social'),
                        TextEntry::make('tax_id')
                            ->label('RUC'),
                        TextEntry::make('is_active')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'De baja'),
                    ]),
                Section::make('Domicilio y contacto')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('fiscal_address')
                            ->label('Domicilio fiscal'),
                        TextEntry::make('local_address')
                            ->label('Dirección del local alquilado'),
                        TextEntry::make('email')
                            ->label('Correo'),
                        TextEntry::make('phone')
                            ->label('Teléfono'),
                        TextEntry::make('sales_contact')
                            ->label('Encargado de ventas'),
                    ]),
                Section::make('Identidad visual y cotización')
                    ->columns(2)
                    ->schema([
                        ImageEntry::make('logo_path')
                            ->label('Logotipo')
                            ->disk('public')
                            ->imageHeight(120),
                        TextEntry::make('primary_color')
                            ->label('Color principal'),
                        TextEntry::make('secondary_color')
                            ->label('Color secundario'),
                        TextEntry::make('quotation_layout')
                            ->label('Diseño de cotización'),
                        TextEntry::make('tax_rate')
                            ->label('IGV')
                            ->suffix('%'),
                        TextEntry::make('product_block_days')
                            ->label('Días de bloqueo de productos')
                            ->suffix(' días'),
                    ]),
            ]);
    }
}
