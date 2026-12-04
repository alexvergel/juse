<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Filament\Resources\Valuations\ValuationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListValuations extends ListRecords
{
    protected static string $resource = ValuationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
