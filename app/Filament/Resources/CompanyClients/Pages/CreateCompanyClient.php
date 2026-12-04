<?php

namespace App\Filament\Resources\CompanyClients\Pages;

use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Models\Company;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

class CreateCompanyClient extends CreateRecord
{
    protected static string $resource = CompanyClientResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $company = Company::query()
            ->where('is_active', true)
            ->findOrFail($data['company_id']);

        if (! $user->hasCompanyPermission($company, 'clients.manage')) {
            throw new AuthorizationException;
        }

        $masterClient = MasterClient::query()->findOrFail($data['master_client_id']);
        $isAvailable = $user->hasRole('super_admin')
            || $masterClient->created_by === $user->id
            || $company->clients()->where('master_client_id', $masterClient->id)->exists();

        if (! $isAvailable) {
            throw new AuthorizationException;
        }

        return parent::handleRecordCreation($data);
    }
}
