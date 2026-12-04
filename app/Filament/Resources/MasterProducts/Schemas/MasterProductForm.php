<?php

namespace App\Filament\Resources\MasterProducts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MasterProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Tipo')
                    ->options([
                        'product' => 'Producto',
                        'spare_part' => 'Repuesto',
                    ])
                    ->live()
                    ->afterStateUpdated(function (Set $set, mixed $state): void {
                        if ($state !== 'product') {
                            $set('spareParts', []);
                        }
                    })
                    ->required(),
                TextInput::make('code')
                    ->label('Código maestro')
                    ->required(),
                TextInput::make('unit_of_measure')
                    ->label('Unidad de medida')
                    ->default(null),
                Textarea::make('description')
                    ->label('Descripción')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('unit_weight')
                    ->label('Peso unitario')
                    ->numeric()
                    ->default(null),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true)
                    ->required(),
                Select::make('spareParts')
                    ->label('Repuestos asociados')
                    ->relationship(
                        name: 'spareParts',
                        titleAttribute: 'description',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('type', 'spare_part')
                            ->where('is_active', true),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->visible(fn (Get $get): bool => $get('type') === 'product')
                    ->columnSpanFull(),
            ]);
    }
}
