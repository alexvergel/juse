<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Valuation;

class ValuationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyCompanyPermission('valuations.view');
    }

    public function view(User $user, Valuation $valuation): bool
    {
        return $user->canViewCommercialRecordFor($valuation->company, (int) $valuation->created_by);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyCompanyPermission('valuations.create');
    }

    public function update(User $user, Valuation $valuation): bool
    {
        return false;
    }

    public function delete(User $user, Valuation $valuation): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Valuation $valuation): bool
    {
        return false;
    }

    public function forceDelete(User $user, Valuation $valuation): bool
    {
        return false;
    }
}
