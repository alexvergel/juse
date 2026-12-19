<?php

namespace App\Filament\Resources\MasterProducts\Tables;

use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Models\MasterProduct;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MasterProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    Split::make([
                        ImageColumn::make('image_path')
                            ->label('Imagen de referencia')
                            ->disk('public')
                            ->defaultImageUrl(asset('images/product-placeholder.svg'))
                            ->alt(fn (?string $state): string => filled($state)
                                ? 'Imagen de referencia del producto'
                                : 'Producto sin imagen cargada')
                            ->imageSize('5rem')
                            ->extraImgAttributes([
                                'class' => 'master-product-card__image',
                                'loading' => 'lazy',
                                'decoding' => 'async',
                            ])
                            ->extraAttributes(['class' => 'master-product-card__media'])
                            ->grow(false),
                        Stack::make([
                            Split::make([
                                TextColumn::make('rubro')
                                    ->label('Rubro')
                                    ->formatStateUsing(fn (string $state): string => MasterProduct::RUBROS[$state] ?? $state)
                                    ->badge()
                                    ->color('gray')
                                    ->searchable()
                                    ->extraAttributes(['class' => 'master-product-card__rubro'])
                                    ->grow(false),
                                TextColumn::make('type')
                                    ->label('Tipo de registro')
                                    ->formatStateUsing(fn (string $state): string => $state === 'spare_part' ? 'Repuesto' : 'Producto')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'spare_part' ? 'warning' : 'primary')
                                    ->searchable()
                                    ->extraAttributes(['class' => 'master-product-card__type'])
                                    ->grow(false),
                                TextColumn::make('is_active')
                                    ->label('Estado')
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                                    ->badge()
                                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                                    ->extraAttributes(['class' => 'master-product-card__status'])
                                    ->grow(false),
                            ])->extraAttributes(['class' => 'master-product-card__badges']),
                            Split::make([
                                TextColumn::make('description')
                                    ->label('Descripción')
                                    ->weight(FontWeight::SemiBold)
                                    ->searchable(query: static function (Builder $query, string $search): Builder {
                                        $searchPattern = '%'.$search.'%';

                                        return $query->where(function (Builder $query) use ($searchPattern): void {
                                            $query
                                                ->where('description', 'like', $searchPattern)
                                                ->orWhere('family', 'like', $searchPattern)
                                                ->orWhere('subfamily', 'like', $searchPattern)
                                                ->orWhere('product_category', 'like', $searchPattern);
                                        });
                                    })
                                    ->wrap()
                                    ->limit(100)
                                    ->tooltip(fn (?string $state): ?string => $state)
                                    ->extraAttributes(['class' => 'master-product-card__description']),
                                TextColumn::make('price_pen')
                                    ->label('Precio (PEN)')
                                    ->numeric(decimalPlaces: 2)
                                    ->prefix('S/ ')
                                    ->placeholder('Sin precio')
                                    ->sortable()
                                    ->extraAttributes(['class' => 'master-product-card__price'])
                                    ->grow(false),
                            ])->extraAttributes(['class' => 'master-product-card__heading']),
                            TextColumn::make('code')
                                ->label('Código')
                                ->formatStateUsing(fn (string $state): string => 'Código '.$state)
                                ->badge()
                                ->color('gray')
                                ->searchable()
                                ->extraAttributes(['class' => 'master-product-card__code'])
                                ->grow(false),
                        ])
                            ->space(2)
                            ->extraAttributes(['class' => 'master-product-card__identity']),
                    ])->extraAttributes(['class' => 'master-product-card__header']),
                    Split::make([
                        TextColumn::make('unit_of_measure')
                            ->label('Unidad')
                            ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Unidad: '.$state : 'Sin unidad')
                            ->searchable()
                            ->extraAttributes(['class' => 'master-product-card__metric']),
                        TextColumn::make('unit_weight')
                            ->label('Peso unitario')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Peso ')
                            ->placeholder('Sin peso')
                            ->sortable()
                            ->extraAttributes(['class' => 'master-product-card__metric']),
                    ])->extraAttributes(['class' => 'master-product-card__metrics']),
                ])->extraAttributes(['class' => 'master-product-card__layout']),
            ])
            ->filters([
                SelectFilter::make('rubro')
                    ->label('Rubro')
                    ->options(MasterProduct::RUBROS),
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
                '2xl' => 4,
            ])
            ->recordClasses('master-product-card')
            ->recordActions([
                ViewAction::make()
                    ->label('Ver más')
                    ->url(fn (MasterProduct $record): string => MasterProductResource::getUrl('view', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('No hay productos registrados')
            ->emptyStateDescription('Registra un producto o importa el catálogo para comenzar.');
    }
}
