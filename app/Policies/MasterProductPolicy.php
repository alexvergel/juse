<?php

namespace App\Policies;

use App\Models\MasterProduct;
use App\Models\User;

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
        return false;
    }
}
