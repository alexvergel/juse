<?php

namespace App\Filament\Resources\Quotations\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class QuotationTerms
{
    public static function fields(): array
    {
        return [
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
        ];
    }
}
