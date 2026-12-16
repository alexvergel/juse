<?php

namespace App\Filament\Resources\MasterClients\Tables;

use App\Models\MasterClient;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MasterClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('legal_name')
            ->columns([
                TextColumn::make('client_code')
                    ->label('ID')
                    ->badge()
                    ->color('gray')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('id', $direction)),
                TextColumn::make('legal_name')
                    ->label('Razón social')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('tax_id')
                    ->label('RUC')
                    ->placeholder('Sin RUC')
                    ->searchable(),
                TextColumn::make('dni')
                    ->label('DNI')
                    ->placeholder('Sin DNI')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Celular')
                    ->placeholder('Sin celular')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo')
                    ->placeholder('Sin correo')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->formatStateUsing(fn (?string $state): string => MasterClient::statusLabel($state))
                    ->badge()
                    ->color(fn (?string $state): string => MasterClient::statusColor($state))
                    ->sortable(),
            ])
            ->stackedOnMobile()
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->authorize('delete')
                    ->authorizationTooltip(),
            ])
            ->emptyStateHeading('No hay clientes registrados')
            ->emptyStateDescription('Registra un cliente o importa un archivo para comenzar.');
    }
}
