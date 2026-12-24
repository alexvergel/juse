<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Models\Role;
use App\Services\PanelCatalog;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    Stack::make([
                        Split::make([
                            TextColumn::make('name')
                                ->label('Rol')
                                ->formatStateUsing(fn (string $state, Role $record): string => $record->display_name)
                                ->searchable(query: function ($query, string $search) {
                                    $matches = Role::where('guard_name', 'web')->get()->filter(fn ($role) => str_contains(mb_strtolower($role->display_name), mb_strtolower($search)))->modelKeys();

                                    return $query->where(fn ($q) => $q->whereIn('roles.id', $matches)->orWhere('roles.name', 'like', '%'.$search.'%'));
                                })
                                ->sortable()
                                ->weight(FontWeight::SemiBold)
                                ->wrap()
                                ->extraAttributes(['class' => 'role-card__name']),
                            TextColumn::make('area.nombre')
                                ->label('Área')
                                ->badge()
                                ->color('gray')
                                ->sortable()
                                ->placeholder('Sin área asignada')
                                ->grow(false)
                                ->extraAttributes(['class' => 'role-card__area']),
                        ])
                            ->extraAttributes(['class' => 'role-card__header']),
                        Split::make([
                            TextColumn::make('permissions_count')
                                ->label('Permisos')
                                ->counts('permissions')
                                ->formatStateUsing(fn (?int $state): string => ($state ?? 0).' permisos')
                                ->badge()
                                ->color('gray')
                                ->sortable()
                                ->grow(false)
                                ->extraAttributes(['class' => 'role-card__stat']),
                            TextColumn::make('users_count')
                                ->label('Usuarios')
                                ->formatStateUsing(fn (?int $state): string => ($state ?? 0).' '.(($state ?? 0) === 1 ? 'usuario' : 'usuarios'))
                                ->badge()
                                ->color('gray')
                                ->sortable()
                                ->grow(false)
                                ->extraAttributes(['class' => 'role-card__stat']),
                        ])
                            ->extraAttributes(['class' => 'role-card__stats']),
                        TextColumn::make('panel_ids')
                            ->label('Paneles habilitados')
                            ->state(fn (Role $record): array => array_values(array_map(
                                fn (string $id): string => PanelCatalog::labels([$id]),
                                array_unique($record->panel_ids ?? [])
                            )))
                            ->description('Paneles habilitados', position: 'above')
                            ->badge()
                            ->color('info')
                            ->wrap()
                            ->placeholder('Sin panel asignado')
                            ->extraAttributes(['class' => 'role-card__panels']),
                    ])
                        ->space(2)
                        ->extraAttributes(['class' => 'role-card__content']),
                ])
                    ->extraAttributes(['class' => 'role-card__layout']),
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 3,
                '2xl' => 4,
            ])
            ->recordClasses('role-card')
            ->filters([
                SelectFilter::make('area_id')->label('Área')->relationship('area', 'nombre'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('No hay roles registrados')
            ->emptyStateDescription('Crea un rol para configurar accesos y permisos del sistema.');
    }
}
