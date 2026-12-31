<?php

namespace App\Filament\Resources\CompanyMemberships\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\CompanyMemberships\CompanyMembershipResource;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;

class EditCompanyMembership extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = CompanyMembershipResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        if (
            ! $user instanceof User
            || ! $user->hasCompanyPermission($this->record->company, 'companies.users.manage')
        ) {
            throw new AuthorizationException;
        }

        $data['company_id'] = $this->record->company_id;

        return $data;
    }
}
