<?php

namespace App\Policies;

use App\Models\CompanyMembership;
use App\Models\User;

class CompanyMembershipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyCompanyPermission('companies.users.manage');
    }

    public function view(User $user, CompanyMembership $membership): bool
    {
        return $user->hasCompanyPermission($membership->company, 'companies.users.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasAnyCompanyPermission('companies.users.manage');
    }

    public function update(User $user, CompanyMembership $membership): bool
    {
        return $user->hasCompanyPermission($membership->company, 'companies.users.manage');
    }

    public function delete(User $user, CompanyMembership $membership): bool
    {
        return $user->hasCompanyPermission($membership->company, 'companies.users.manage');
    }
}
