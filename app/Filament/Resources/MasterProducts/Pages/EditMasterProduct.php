<?php

namespace App\Filament\Resources\MasterProducts\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use Filament\Resources\Pages\EditRecord;

class EditMasterProduct extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = MasterProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getSaveFormAction()->formId('form'),
            $this->getCancelFormAction(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }
}
