<?php

namespace App\Filament\Resources\MasterClients\Pages;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateMasterClient extends CreateRecord
{
    protected static string $resource = MasterClientResource::class;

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
