<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\Company;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;

class CreateCompanyProduct extends CreateRecord
{
    protected static string $resource = CompanyProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $company = Company::query()->findOrFail($data['company_id']);

        if (
            ! $company->is_active
            || ! $user instanceof User
            || ! $user->hasCompanyPermission($company, 'company_catalog.manage')
        ) {
            throw new AuthorizationException;
        }

        return $data;
    }
}
