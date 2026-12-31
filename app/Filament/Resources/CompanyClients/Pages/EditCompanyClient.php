<?php

namespace App\Filament\Resources\CompanyClients\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

class EditCompanyClient extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = CompanyClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $record instanceof CompanyClient) {
            throw new AuthorizationException;
        }

        $company = $record->company()->where('is_active', true)->firstOrFail();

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

        return parent::handleRecordUpdate($record, $data);
    }
}
