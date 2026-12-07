<?php

namespace App\Policies;

use App\Models\CompanyProduct;
use App\Models\ProductUnlock;
use App\Models\User;

class CompanyProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn ($query) => $query->where('is_active', true))
                ->whereHas('role.permissions', fn ($query) => $query->where('name', 'company_catalog.view'))
                ->exists();
    }

    public function view(User $user, CompanyProduct $companyProduct): bool
    {
        return $user->hasCompanyPermission($companyProduct->company, 'company_catalog.view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn ($query) => $query->where('is_active', true))
                ->whereHas('role.permissions', fn ($query) => $query->where('name', 'company_catalog.manage'))
                ->exists();
    }

    public function update(User $user, CompanyProduct $companyProduct): bool
    {
        return $user->hasCompanyPermission($companyProduct->company, 'company_catalog.manage');
    }

    public function delete(User $user, CompanyProduct $companyProduct): bool
    {
        return $user->hasCompanyPermission($companyProduct->company, 'company_catalog.manage')
            && ! $companyProduct->valuationItems()->exists()
            && ! ProductUnlock::query()
                ->where('company_product_id', $companyProduct->getKey())
                ->exists();
    }
}
