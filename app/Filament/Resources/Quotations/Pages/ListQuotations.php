<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListQuotations extends ListRecords
{
    protected static string $resource = QuotationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'todas' => Tab::make('Todas'),
            'borradores' => Tab::make('Borradores')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('draft')),
            'emitidas' => Tab::make('Emitidas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('issued')),
            'enviadas' => Tab::make('Enviadas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('sent')),
            'negociacion' => Tab::make('En negociación')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('negotiating')),
            'aprobadas' => Tab::make('Aprobadas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('approved')),
            'rechazadas' => Tab::make('Rechazadas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('rejected')),
            'vencidas' => Tab::make('Vencidas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withStatus('expired')),
        ];
    }
}
