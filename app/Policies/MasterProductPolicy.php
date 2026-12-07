<?php

namespace App\Policies;

use App\Models\MasterProduct;
use App\Models\User;
use App\Models\ValuationItem;

class MasterProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasPermissionTo('catalog.view');
    }

    public function view(User $user, MasterProduct $masterProduct): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasPermissionTo('catalog.view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasPermissionTo('catalog.manage');
    }

    public function update(User $user, MasterProduct $masterProduct): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, MasterProduct $masterProduct): bool
    {
        if (! $user->hasRole('super_admin') && ! $user->hasPermissionTo('catalog.manage')) {
            return false;
        }

        return ! $masterProduct->companyCatalogEntries()->exists()
            && ! $masterProduct->spareParts()->exists()
            && ! $masterProduct->usedInMasterProducts()->exists()
            && ! ValuationItem::query()
                ->where('master_product_id', $masterProduct->getKey())
                ->exists();
    }
}
