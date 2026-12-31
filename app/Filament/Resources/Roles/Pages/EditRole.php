<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    use ChecksConcurrentEdits {
        afterSave as protected refreshEditVersion;
    }

    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $user = Filament::auth()->user();
        $role = $this->getRecord();

        if ($user instanceof User && $role instanceof Role && $role->name === 'super_admin') {
            $user->assignRole($role);
        }

        $this->refreshEditVersion();
    }
}
