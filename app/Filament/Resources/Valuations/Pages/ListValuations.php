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
            'sin_cotizar' => Tab::make('Sin cotizar')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereDoesntHave('quotations')),
            'cotizadas' => Tab::make('Cotizadas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('quotations')),
        ];
    }
}
