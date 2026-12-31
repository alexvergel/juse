<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            $this->getSaveFormAction()->formId('form'),
            $this->getCancelFormAction(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['email_password']);

        return $data;
    }
}
