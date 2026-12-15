<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class CompanyInfolist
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
                            ->columns(['default' => 1, 'md' => 5])
                            ->columnSpan(['default' => 'full', 'xl' => 2])
                            ->schema([
                                TextEntry::make('legal_name')
                                    ->label('Razón social')
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                TextEntry::make('company_code')
                                    ->label('ID de empresa')
                                    ->columnSpan(['default' => 'full', 'md' => 1]),
                                TextEntry::make('tax_id')
                                    ->label('RUC')
                                    ->columnSpan(['default' => 'full', 'md' => 1]),
                                TextEntry::make('is_active')
                                    ->label('Estado')
                                    ->badge()
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'De baja')
                                    ->columnSpan(['default' => 'full', 'md' => 1]),
                                TextEntry::make('employee_count')
                                    ->label('N.° de trabajadores')
                                    ->placeholder('Sin registrar')
                                    ->columnSpan(['default' => 'full', 'md' => 1]),
                                Grid::make(['default' => 1, 'md' => 2])
                                    ->schema([
                                        TextEntry::make('fiscal_address')
                                            ->label('Domicilio fiscal'),
                                        TextEntry::make('local_address')
                                            ->label('Dirección del local alquilado'),
                                    ])
                                    ->columnSpanFull(),
                                TextEntry::make('email')
                                    ->label('Correo')
                                    ->columnSpan(['default' => 'full', 'md' => 2]),
                                TextEntry::make('phone')
                                    ->label('Teléfono')
                                    ->columnSpan(['default' => 'full', 'md' => 1]),
                            ]),
                        Section::make('Identidad visual y cotización')
                            ->description('Logotipo, colores y preferencias de cotización.')
                            ->icon(Heroicon::OutlinedSwatch)
                            ->columns(1)
                            ->columnSpan(['default' => 'full', 'xl' => 1])
                            ->schema([
                                ImageEntry::make('logo_path')
                                    ->label('Logotipo')
                                    ->disk('public')
                                    ->imageHeight(144)
                                    ->defaultImageUrl(asset('images/company-placeholder.svg'))
                                    ->alt('Logotipo de la empresa')
                                    ->columnSpanFull(),
                                TextEntry::make('primary_color')
                                    ->label('Color principal')
                                    ->formatStateUsing(fn (?string $state): HtmlString|string => self::formatColorEntry($state)),
                                TextEntry::make('secondary_color')
                                    ->label('Color secundario')
                                    ->formatStateUsing(fn (?string $state): HtmlString|string => self::formatColorEntry($state)),
                                TextEntry::make('quotation_layout')
                                    ->label('Diseño de cotización'),
                                TextEntry::make('tax_rate')
                                    ->label('IGV')
                                    ->suffix('%'),
                                TextEntry::make('product_block_days')
                                    ->label('Días de bloqueo de productos')
                                    ->suffix(' días'),
                            ]),
                    ]),
                Grid::make(['default' => 1, 'xl' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Representantes y responsables')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                RepeatableEntry::make('ruc_representatives')
                                    ->label('Representantes legales')
                                    ->schema([
                                        TextEntry::make('numero_de_documento')
                                            ->label('DNI'),
                                        TextEntry::make('nombre')
                                            ->label('Nombre'),
                                        TextEntry::make('cargo')
                                            ->label('Cargo'),
                                        TextEntry::make('fecha_desde')
                                            ->label('Vigente desde'),
                                    ])
                                    ->columns(4)
                                    ->columnSpanFull(),
                                TextEntry::make('sales_contact')
                                    ->label('Encargado de ventas')
                                    ->columnSpanFull(),
                                TextEntry::make('sales_contact_dni')
                                    ->label('DNI del encargado de ventas'),
                                TextEntry::make('sales_contact_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->date('d/m/Y'),
                                TextEntry::make('warehouse_contact')
                                    ->label('Encargado del almacén'),
                                TextEntry::make('warehouse_contact_dni')
                                    ->label('DNI del encargado del almacén'),
                                TextEntry::make('warehouse_contact_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->date('d/m/Y'),
                                TextEntry::make('warehouse_manager')
                                    ->label('Jefe de almacén'),
                                TextEntry::make('warehouse_manager_dni')
                                    ->label('DNI del jefe de almacén'),
                                TextEntry::make('warehouse_manager_hired_at')
                                    ->label('Fecha de ingreso')
                                    ->date('d/m/Y'),
                            ]),
                        Section::make('Actividad y facturación')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                TextEntry::make('invoice_start_date')
                                    ->label('Inicio de facturación')
                                    ->date('d/m/Y'),
                                TextEntry::make('primary_activity_number')
                                    ->label('Actividad principal'),
                                TextEntry::make('activity_number')
                                    ->label('Actividades secundarias'),
                                TextEntry::make('activity_detail')
                                    ->label('Detalle de la actividad')
                                    ->columnSpanFull(),
                                TextEntry::make('observation')
                                    ->label('Observación')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    private static function formatColorEntry(?string $color): HtmlString|string
    {
        if (! filled($color)) {
            return 'Sin definir';
        }

        if (preg_match('/\A#[\da-f]{6}\z/i', $color) !== 1) {
            return 'Color no válido';
        }

        $color = strtoupper($color);

        return new HtmlString(sprintf(
            '<div class="company-infolist-color"><span class="company-infolist-color__swatch" style="background-color: %1$s" aria-hidden="true"></span><code class="company-infolist-color__hex">%1$s</code></div>',
            $color,
        ));
    }
}
