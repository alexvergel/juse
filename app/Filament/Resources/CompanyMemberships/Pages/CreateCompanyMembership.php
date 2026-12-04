<?php

namespace App\Filament\Resources\CompanyMemberships\Pages;

use App\Filament\Resources\CompanyMemberships\CompanyMembershipResource;
use App\Models\Company;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;

class CreateCompanyMembership extends CreateRecord
{
    protected static string $resource = CompanyMembershipResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $company = Company::query()->findOrFail($data['company_id']);

        if (
            ! $company->is_active
            || ! $user instanceof User
            || ! $user->hasCompanyPermission($company, 'companies.users.manage')
        ) {
            throw new AuthorizationException;
        }

        return $data;
    }
}
