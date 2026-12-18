<?php

namespace App\Filament\Resources\MasterClients\Pages;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateMasterClient extends CreateRecord
{
    protected static string $resource = MasterClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            $this->getCreateFormAction()->formId('form'),
            ...($this->canCreateAnother() ? [$this->getCreateAnotherFormAction()] : []),
            $this->getCancelFormAction(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        if (! $user->hasRole('super_admin')) {
            unset($data['email_password']);
        }

        return [
            ...$data,
            'created_by' => $user->getKey(),
        ];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Cliente registrado';
    }
}
