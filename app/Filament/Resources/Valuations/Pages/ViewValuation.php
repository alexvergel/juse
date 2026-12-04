<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Actions\Quotations\CreateQuotation;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\User;
use App\Models\Valuation;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewValuation extends ViewRecord
{
    protected static string $resource = ValuationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createQuotation')
                ->label('Crear cotización')
                ->icon(Heroicon::DocumentPlus)
                ->color('primary')
                ->fillForm(fn (Valuation $record): array => [
                    'delivery_address' => $record->client_delivery_address,
                ])
                ->schema([
                    TextInput::make('quotation_number')
                        ->label('N.º de cotización')
                        ->required()
                        ->maxLength(50),
                    Select::make('currency')
                        ->label('Moneda')
                        ->options([
                            'PEN' => 'Soles (PEN)',
                            'USD' => 'Dólares (USD)',
                        ])
                        ->required()
                        ->default('PEN'),
                    TextInput::make('payment_method')
                        ->label('Forma de pago')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('validity_days')
                        ->label('Validez de la cotización (días)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(365),
                    TextInput::make('payment_due_days')
                        ->label('Plazo de pago (días)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(365),
                    TextInput::make('delivery_term')
                        ->label('Plazo de entrega')
                        ->maxLength(255),
                    TextInput::make('delivery_address')
                        ->label('Lugar de entrega')
                        ->maxLength(255),
                    TextInput::make('request_number')
                        ->label('N.º de solicitud')
                        ->maxLength(100),
                    TextInput::make('delivery_responsible')
                        ->label('Responsable de entrega')
                        ->maxLength(255),
                ])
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

                    $this->redirect(QuotationResource::getUrl('view', ['record' => $quotation]));
                }),
            Action::make('downloadExcel')
                ->label('Exportar valorización')
                ->icon(Heroicon::ArrowDownTray)
                ->url(fn (Valuation $record): string => route('cotizacion.exports.valuations.excel', $record))
                ->openUrlInNewTab(),
        ];
    }
}
