<?php

namespace App\Policies;

use App\Models\Area;
use App\Models\User;

class AreaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function view(User $user, Area $area): bool
    {
        return $user->hasRole('super_admin') && $area->exists;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, Area $area): bool
    {
        return $user->hasRole('super_admin') && $area->exists;
    }

    public function delete(User $user, Area $area): bool
    {
        return $user->hasRole('super_admin') && ! $area->roles()->exists();
    }
}
