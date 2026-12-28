<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyCompanyPermission('valuations.view');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $user->canViewCommercialRecordFor($quotation->company, (int) $quotation->created_by);
    }

    public function create(User $user, ?Company $company = null): bool
    {
        return $company === null
            ? $user->hasAnyCompanyPermission('valuations.create')
            : $user->hasCompanyPermission($company, 'valuations.create');
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return false;
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        return false;
    }

    public function restore(User $user, Quotation $quotation): bool
    {
        return false;
    }

    public function forceDelete(User $user, Quotation $quotation): bool
    {
        return false;
    }
}
