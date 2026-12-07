<?php

namespace App\Policies;

use App\Models\CompanyClient;
use App\Models\ProductUnlock;
use App\Models\User;

class CompanyClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyCompanyPermission('clients.view');
    }

    public function view(User $user, CompanyClient $companyClient): bool
    {
        return $user->hasCompanyPermission($companyClient->company, 'clients.view');
    }

    public function create(User $user): bool
    {
        return $user->hasAnyCompanyPermission('clients.manage');
    }

    public function update(User $user, CompanyClient $companyClient): bool
    {
        return $user->hasCompanyPermission($companyClient->company, 'clients.manage');
    }

    public function delete(User $user, CompanyClient $companyClient): bool
    {
        return $user->hasCompanyPermission($companyClient->company, 'clients.manage')
            && ! $companyClient->valuations()->exists()
            && ! ProductUnlock::query()
                ->where('company_client_id', $companyClient->getKey())
                ->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, CompanyClient $companyClient): bool
    {
        return false;
    }

    public function forceDelete(User $user, CompanyClient $companyClient): bool
    {
        return false;
    }
}
