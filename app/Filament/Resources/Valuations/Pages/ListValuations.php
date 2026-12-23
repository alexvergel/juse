<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Filament\Resources\Valuations\ValuationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListValuations extends ListRecords
{
    protected static string $resource = ValuationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DraftPicker::make(),
            CreateAction::make()
                ->label('Nueva valorización')
                ->icon(Heroicon::Plus),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'todas' => Tab::make('Todas'),
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereDate('valuations.valued_at', today())),
            'semana' => Tab::make('Esta semana')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereBetween('valuations.valued_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek(),
                ])),
            'mes' => Tab::make('Este mes')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereBetween('valuations.valued_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])),
        ];
    }
}
