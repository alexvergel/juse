<?php

namespace App\Filament\Resources\CompanyClients\Schemas;

use App\Models\CompanyClient;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CompanyClientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Identificación y contacto')
                            ->description('Datos del cliente y su relación con la empresa.')
                            ->icon(Heroicon::OutlinedUserGroup)
                            ->columns(['default' => 1, 'md' => 2])
                            ->columnSpan(['default' => 'full', 'xl' => 2])
                            ->schema([
                                TextEntry::make('masterClient.client_code')
                                    ->label('ID de cliente'),
                                TextEntry::make('status')
                                    ->label('Estado')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state): string => CompanyClient::statusLabel($state))
                                    ->color(fn (?string $state): string => CompanyClient::statusColor($state)),
                                TextEntry::make('company.legal_name')
                                    ->label('Empresa')
                                    ->columnSpanFull(),
                                TextEntry::make('masterClient.legal_name')
                                    ->label('Razón social')
                                    ->columnSpanFull(),
                                TextEntry::make('masterClient.tax_id')
                                    ->label('RUC'),
                                TextEntry::make('masterClient.dni')
                                    ->label('DNI'),
                                TextEntry::make('masterClient.phone')
                                    ->label('Celular'),
                                TextEntry::make('masterClient.email')
                                    ->label('Correo')
                                    ->columnSpanFull(),
                                TextEntry::make('masterClient.fiscal_address')
                                    ->label('Domicilio fiscal')
                                    ->columnSpanFull(),
                            ]),
                        Section::make('Operación y entrega')
                            ->description('Recepción de documentos, logística y coordinación.')
                            ->icon(Heroicon::OutlinedClipboardDocumentList)
                            ->columns(1)
                            ->columnSpan(['default' => 'full', 'xl' => 1])
                            ->schema([
                                TextEntry::make('productive_site_address')
                                    ->label('Sede productiva'),
                                TextEntry::make('deposit_address')
                                    ->label('Depósito'),
                                TextEntry::make('delivery_address')
                                    ->label('Lugar de entrega para cotizaciones'),
                                TextEntry::make('invoice_documents')
                                    ->label('Factura y documentos'),
                                TextEntry::make('grr')
                                    ->label('GRR'),
                                TextEntry::make('requester_area')
                                    ->label('Solicitante / área'),
                                TextEntry::make('contact_person')
                                    ->label('Encargado'),
                            ]),
                    ]),
            ]);
    }
}
