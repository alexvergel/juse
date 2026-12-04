<?php

namespace App\Filament\Resources\Quotations\Tables;

use App\Models\Quotation;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class QuotationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('quotation_number')
                    ->label('N.º cotización')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('issued_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('company.legal_name')
                    ->label('Empresa')
                    ->searchable(),
                TextColumn::make('valuation.client_name')
                    ->label('Destinatario')
                    ->searchable(),
                TextColumn::make('currency')
                    ->label('Moneda')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'PEN' ? 'success' : 'info'),
                TextColumn::make('total')
                    ->label('Total cotizado')
                    ->state(function (Quotation $record): string {
                        $total = $record->currency === 'PEN'
                            ? $record->valuation->total_pen
                            : $record->valuation->total_usd;

                        return number_format((float) $total, 2, '.', ',').' '.$record->currency;
                    }),
            ])
            ->filters([])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([])
            ->defaultSort('issued_at', 'desc');
    }
}
