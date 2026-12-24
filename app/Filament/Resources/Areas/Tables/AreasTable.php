<?php

namespace App\Filament\Resources\Areas\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AreasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    Stack::make([
                        Split::make([
                            TextColumn::make('nombre')
                                ->label('Área')
                                ->weight(FontWeight::SemiBold)
                                ->searchable()
                                ->sortable()
                                ->wrap()
                                ->extraAttributes(['class' => 'area-card__name']),
                            TextColumn::make('roles_count')
                                ->label('Roles asignados')
                                ->counts('roles')
                                ->formatStateUsing(fn (?int $state): string => ($state ?? 0).' '.(($state ?? 0) === 1 ? 'rol' : 'roles'))
                                ->badge()
                                ->color('gray')
                                ->sortable()
                                ->grow(false)
                                ->extraAttributes(['class' => 'area-card__roles']),
                        ])
                            ->extraAttributes(['class' => 'area-card__header']),
                        TextColumn::make('descripcion')
                            ->label('Descripción')
                            ->limit(150)
                            ->placeholder('Sin descripción registrada')
                            ->tooltip(fn (?string $state): ?string => $state)
                            ->wrap()
                            ->extraAttributes(['class' => 'area-card__description']),
                    ])
                        ->space(2)
                        ->extraAttributes(['class' => 'area-card__content']),
                ])
                    ->extraAttributes(['class' => 'area-card__layout']),
            ])
            ->filters([
                //
            ])
            ->contentGrid([
                'md' => 2,
                '2xl' => 3,
            ])
            ->recordClasses('area-card')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('No hay áreas registradas')
            ->emptyStateDescription('Crea un área para organizar los roles y accesos de la empresa.');
    }
}
