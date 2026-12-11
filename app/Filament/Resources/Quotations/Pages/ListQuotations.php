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
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereDate('quotations.issued_at', today())),
            'semana' => Tab::make('Esta semana')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereBetween('quotations.issued_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek(),
                ])),
            'mes' => Tab::make('Este mes')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereBetween('quotations.issued_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])),
        ];
    }
}
