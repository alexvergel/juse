<?php

namespace App\Filament\Resources\Valuations\Schemas;

use App\Actions\Quotations\CreateQuotation;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Quotations\Schemas\QuotationTerms;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use App\Support\Pen;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Enums\Width;

class ValuationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->extraAttributes(['class' => 'cz-doc-head'])
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(['default' => 2, 'md' => 3, 'xl' => 6])->schema([
                            TextEntry::make('id')
                                ->label('N.º valorización')
                                ->formatStateUsing(fn (int|string $state): string => 'V-'.str_pad((string) $state, 4, '0', STR_PAD_LEFT))
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('commercial_status')
                                ->label('Estado')
                                ->badge()
                                ->state(fn (Valuation $record): string => $record->quotations()->exists() ? 'Cotizada' : 'Sin cotizar')
                                ->color(fn (string $state): string => $state === 'Cotizada' ? 'success' : 'warning'),
                            TextEntry::make('client_name')
                                ->label('Cliente')
                                ->size(TextSize::Large)
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('company.legal_name')
                                ->label('Empresa'),
                            TextEntry::make('valued_at')
                                ->label('Fecha de valorización')
                                ->date('d/m/Y'),
                            TextEntry::make('creator.name')
                                ->label('Registrado por'),
                        ]),
                    ]),
                Grid::make(['default' => 1, 'xl' => 3])
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'cz-doc'])
                    ->schema([
                        Group::make([
                            Tabs::make('valuation_tabs')
                                ->tabs([
                                    Tab::make('Detalle')
                                        ->icon('heroicon-o-cube')
                                        ->schema([
                                            RepeatableEntry::make('items')
                                                ->hiddenLabel()
                                                ->label('Detalle de productos')
                                                ->table([
                                                    TableColumn::make('Código'),
                                                    TableColumn::make('Producto'),
                                                    TableColumn::make('Cantidad')->alignment(Alignment::End),
                                                    TableColumn::make('P. unitario con IGV (S/)')->alignment(Alignment::End),
                                                    TableColumn::make('P. unitario sin IGV (S/)')->alignment(Alignment::End),
                                                    TableColumn::make('Total con IGV (S/)')->alignment(Alignment::End),
                                                    TableColumn::make('Total con IGV (USD)')->alignment(Alignment::End),
                                                    TableColumn::make('Peso (kg)')->alignment(Alignment::End),
                                                ])
                                                ->schema([
                                                    TextEntry::make('product_code')
                                                        ->label('Código'),
                                                    TextEntry::make('product_description')
                                                        ->label('Producto'),
                                                    TextEntry::make('quantity')
                                                        ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 4, '.', ''), '0'), '.') ?: '0')
                                                        ->label('Cantidad'),
                                                    TextEntry::make('unit_price_pen')->formatStateUsing(Pen::format(...))
                                                        ->label('P. unitario con IGV (S/)'),
                                                    TextEntry::make('unit_net_pen')->formatStateUsing(Pen::format(...))
                                                        ->label('P. unitario sin IGV (S/)'),
                                                    TextEntry::make('line_total_pen')->formatStateUsing(Pen::format(...))
                                                        ->label('Total con IGV (S/)'),
                                                    TextEntry::make('line_total_usd')
                                                        ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, '.', ','))
                                                        ->label('Total con IGV (USD)'),
                                                    TextEntry::make('total_weight')
                                                        ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, '.', ','))
                                                        ->label('Peso (kg)'),
                                                ]),
                                        ]),
                                    Tab::make('Cotizaciones relacionadas')
                                        ->icon('heroicon-o-document-text')
                                        ->badge(fn (Valuation $record): ?int => ($count = $record->quotations()->count()) > 0 ? $count : null)
                                        ->schema([
                                            // Estado vacío: texto + botón de acción directo
                                            TextEntry::make('no_quotations')
                                                ->hiddenLabel()
                                                ->state('Esta valorización aún no tiene cotizaciones asociadas.')
                                                ->visible(fn (Valuation $record): bool => ! $record->quotations()->exists()),
                                            SchemaActions::make([
                                                Action::make('createQuotationInline')
                                                    ->label('Crear cotización')
                                                    ->icon('heroicon-o-document-plus')
                                                    ->color('primary')
                                                    ->modalWidth(Width::FourExtraLarge)
                                                    ->fillForm(fn (Valuation $record): array => [
                                                        'issued_at' => today()->toDateString(),
                                                        'delivery_address' => $record->client_delivery_address,
                                                    ])
                                                    ->schema(QuotationTerms::fields())
                                                    ->action(function (array $data, Valuation $record, CreateQuotation $createQuotation): void {
                                                        $user = Filament::auth()->user();

                                                        if (! $user instanceof User) {
                                                            abort(403);
                                                        }

                                                        $quotation = $createQuotation->handle($user, $record, $data);

                                                        Notification::make()
                                                            ->title('Cotización creada')
                                                            ->success()
                                                            ->send();

                                                        redirect(QuotationResource::getUrl('view', ['record' => $quotation]));
                                                    }),
                                            ])
                                                ->visible(fn (Valuation $record): bool => ! $record->quotations()->exists()
                                                    && $record->items()->count() <= 20
                                                    && (($user = Filament::auth()->user()) instanceof User)
                                                    && $user->hasCompanyPermission($record->company, 'valuations.create')),

                                            // Lista de cotizaciones existentes
                                            RepeatableEntry::make('quotations')
                                                ->hiddenLabel()
                                                ->visible(fn (Valuation $record): bool => $record->quotations()->exists())
                                                ->table([
                                                    TableColumn::make('N.º cotización'),
                                                    TableColumn::make('Versión')->alignment(Alignment::End),
                                                    TableColumn::make('Emisión'),
                                                    TableColumn::make('Estado'),
                                                    TableColumn::make('Moneda'),
                                                ])
                                                ->schema([
                                                    TextEntry::make('quotation_number')
                                                        ->label('N.º cotización')
                                                        ->weight(FontWeight::SemiBold)
                                                        ->url(fn (Quotation $record): string => QuotationResource::getUrl('view', ['record' => $record])),
                                                    TextEntry::make('version')
                                                        ->label('Versión'),
                                                    TextEntry::make('issued_at')
                                                        ->label('Emisión')
                                                        ->date('d/m/Y'),
                                                    TextEntry::make('status')
                                                        ->label('Estado')
                                                        ->badge()
                                                        ->state(fn (Quotation $record): string => $record->commercialStatus())
                                                        ->formatStateUsing(fn (string $state): string => Quotation::STATES[$state] ?? $state)
                                                        ->color(fn (string $state): string => match ($state) {
                                                            'approved' => 'success',
                                                            'expired', 'rejected' => 'danger',
                                                            'negotiating' => 'warning',
                                                            'issued' => 'info',
                                                            'sent' => 'primary',
                                                            default => 'gray',
                                                        }),
                                                    TextEntry::make('currency')
                                                        ->label('Moneda')
                                                        ->badge(),
                                                ]),
                                        ]),
                                    Tab::make('Desbloqueos')
                                        ->icon('heroicon-o-lock-open')
                                        ->badge(fn (Valuation $record): ?int => ($count = $record->productUnlocks()->count()) > 0 ? $count : null)
                                        ->schema([
                                            TextEntry::make('no_unlocks')
                                                ->hiddenLabel()
                                                ->state('No se realizaron desbloqueos forzados en esta valorización.')
                                                ->visible(fn (Valuation $record): bool => ! $record->productUnlocks()->exists()),
                                            RepeatableEntry::make('productUnlocks')
                                                ->hiddenLabel()
                                                ->visible(fn (Valuation $record): bool => $record->productUnlocks()->exists())
                                                ->table([
                                                    TableColumn::make('Producto'),
                                                    TableColumn::make('Responsable'),
                                                    TableColumn::make('Motivo'),
                                                    TableColumn::make('Fecha y hora'),
                                                ])
                                                ->schema([
                                                    TextEntry::make('companyProduct.masterProduct.description')
                                                        ->label('Producto'),
                                                    TextEntry::make('user.name')
                                                        ->label('Responsable'),
                                                    TextEntry::make('reason')
                                                        ->label('Motivo'),
                                                    TextEntry::make('unlocked_at')
                                                        ->label('Fecha y hora')
                                                        ->dateTime('d/m/Y H:i'),
                                                ]),
                                        ]),
                                ]),
                        ])
                            ->columnSpan(['default' => 1, 'xl' => 2]),
                        Group::make([
                            Section::make('Totales')
                                ->icon('heroicon-o-calculator')
                                ->extraAttributes(['class' => 'cz-doc-totals'])
                                ->schema([
                                    TextEntry::make('total_pen')->formatStateUsing(Pen::format(...))
                                        ->label('Total PEN')
                                        ->prefix('S/ ')
                                        ->size(TextSize::Large)
                                        ->weight(FontWeight::SemiBold)
                                        ->extraEntryWrapperAttributes(['class' => 'cz-total-main']),
                                    TextEntry::make('subtotal_pen')->formatStateUsing(Pen::format(...))
                                        ->label('Subtotal PEN')
                                        ->prefix('S/ ')
                                        ->inlineLabel(),
                                    TextEntry::make('tax_pen')->formatStateUsing(Pen::format(...))
                                        ->label('IGV PEN')
                                        ->prefix('S/ ')
                                        ->inlineLabel(),
                                    TextEntry::make('total_usd')
                                        ->label('Total USD')
                                        ->prefix('$ ')
                                        ->size(TextSize::Large)
                                        ->weight(FontWeight::SemiBold)
                                        ->extraEntryWrapperAttributes(['class' => 'cz-total-main cz-total-main--secondary']),
                                    TextEntry::make('subtotal_usd')
                                        ->label('Subtotal USD')
                                        ->prefix('$ ')
                                        ->inlineLabel(),
                                    TextEntry::make('tax_usd')
                                        ->label('IGV USD')
                                        ->prefix('$ ')
                                        ->inlineLabel(),
                                    TextEntry::make('total_weight')
                                        ->label('Peso total (kg)')
                                        ->inlineLabel(),
                                ]),
                            Section::make('Datos del cliente')
                                ->icon('heroicon-o-user-circle')
                                ->schema([
                                    TextEntry::make('client_tax_id')
                                        ->label('RUC / documento')
                                        ->placeholder('—'),
                                    TextEntry::make('client_fiscal_address')
                                        ->label('Domicilio fiscal')
                                        ->placeholder('—'),
                                    TextEntry::make('client_delivery_address')
                                        ->label('Lugar de entrega')
                                        ->placeholder('—'),
                                    TextEntry::make('client_email')
                                        ->label('Correo')
                                        ->placeholder('—'),
                                    TextEntry::make('client_phone')
                                        ->label('Teléfono')
                                        ->placeholder('—'),
                                ]),
                            Section::make('Parámetros de cálculo')
                                ->icon('heroicon-o-adjustments-horizontal')
                                ->collapsible()
                                ->schema([
                                    TextEntry::make('created_at')
                                        ->label('Registro en el sistema')
                                        ->dateTime('d/m/Y H:i')
                                        ->inlineLabel(),
                                    TextEntry::make('exchange_rate')
                                        ->formatStateUsing(fn ($state): string => number_format((float) $state, 3, '.', ''))
                                        ->label('Tipo de cambio PEN/USD')
                                        ->inlineLabel(),
                                    TextEntry::make('tax_rate')
                                        ->label('IGV (%)')
                                        ->inlineLabel(),
                                ]),
                        ])
                            ->extraAttributes(['class' => 'cz-doc__aside'])
                            ->columnSpan(['default' => 1, 'xl' => 1]),
                    ]),
            ]);
    }
}
