<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;

class EditCompanyProduct extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = CompanyProductResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();
        $company = $this->record->company;

        if (
            ! $user instanceof User
            || ! $user->hasCompanyPermission($company, 'company_catalog.manage')
        ) {
            throw new AuthorizationException;
        }

        $data['company_id'] = $this->record->company_id;

        return $data;
    }
}
