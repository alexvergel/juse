<?php

namespace App\Policies;

use App\Models\MasterClient;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MasterClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasAnyCompanyPermission('clients.view');
    }

    public function view(User $user, MasterClient $masterClient): bool
    {
        return $user->hasRole('super_admin')
            || $this->ownsUnassignedClient($user, $masterClient)
            || $this->hasAssociatedCompanyPermission($user, $masterClient, 'clients.view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasAnyCompanyPermission('clients.manage');
    }

    public function update(User $user, MasterClient $masterClient): bool
    {
        return $user->hasRole('super_admin')
            || $this->ownsUnassignedClient($user, $masterClient)
            || $this->hasAssociatedCompanyPermission($user, $masterClient, 'clients.manage');
    }

    public function delete(User $user, MasterClient $masterClient): bool|Response
    {
        if (! $user->hasRole('super_admin') && ! $this->update($user, $masterClient)) {
            return false;
        }

        if ($masterClient->companyClients()->exists()) {
            return Response::deny('Retira primero las asignaciones del cliente para poder eliminarlo.');
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, MasterClient $masterClient): bool
    {
        return false;
    }

    public function forceDelete(User $user, MasterClient $masterClient): bool
    {
        return false;
    }

    private function ownsUnassignedClient(User $user, MasterClient $masterClient): bool
    {
        return $masterClient->created_by === $user->getKey()
            && ! $masterClient->companyClients()->exists();
    }

    private function hasAssociatedCompanyPermission(
        User $user,
        MasterClient $masterClient,
        string $permission,
    ): bool {
        return $masterClient->companyClients()
            ->whereIn(
                'company_id',
                $user->accessibleCompanies([$permission])->select('companies.id'),
            )
            ->exists();
    }
}
