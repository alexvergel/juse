<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function view(User $user, User $record): bool
    {
        return $user->hasRole('super_admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, User $record): bool
    {
        return $user->hasRole('super_admin');
    }

    public function delete(User $user, User $record): bool
    {
        if (! $user->hasRole('super_admin') || $user->is($record)) {
            return false;
        }

        if (! $record->hasRole('super_admin')) {
            return true;
        }

        return User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query
                ->where('name', 'super_admin')
                ->where('guard_name', 'web'))
            ->count() > 1;
    }
}
