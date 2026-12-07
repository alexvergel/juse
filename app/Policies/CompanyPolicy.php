<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\ProductUnlock;
use App\Models\Quotation;
use App\Models\User;
use App\Models\ValuationItem;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn ($query) => $query->where('is_active', true))
                ->exists();
    }

    public function view(User $user, Company $company): bool
    {
        return $user->hasCompanyAccess($company);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, Company $company): bool
    {
        return $user->hasCompanyPermission($company, 'companies.update');
    }

    public function delete(User $user, Company $company): bool
    {
        if (! $user->hasRole('super_admin')) {
            return false;
        }

        return ! $company->memberships()->exists()
            && ! $company->catalogProducts()->exists()
            && ! $company->clients()->exists()
            && ! $company->valuations()->exists()
            && ! ValuationItem::query()->where('company_id', $company->getKey())->exists()
            && ! ProductUnlock::query()->where('company_id', $company->getKey())->exists()
            && ! Quotation::query()->where('company_id', $company->getKey())->exists();
    }
}
