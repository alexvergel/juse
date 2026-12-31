<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use ChecksConcurrentEdits {
        afterSave as protected refreshEditVersion;
    }

    protected static string $resource = UserResource::class;

    protected AdminNotificationService $adminNotifications;

    public function getTitle(): string
    {
        return 'Editar administrador';
    }

    /**
     * @var list<int>
     */
    protected array $roleIdsBeforeSave = [];

    public function boot(AdminNotificationService $adminNotifications): void
    {
        $this->adminNotifications = $adminNotifications;
    }

    protected function beforeSave(): void
    {
        $user = $this->getRecord();

        if ($user instanceof User) {
            $this->roleIdsBeforeSave = $user->roles()->pluck('roles.id')->sort()->values()->all();
        }
    }

    protected function afterSave(): void
    {
        $this->refreshEditVersion();

        $user = $this->getRecord();

        if (
            ! $user instanceof User
            || array_diff(array_keys($user->getChanges()), ['updated_at']) !== []
            || $this->roleIdsBeforeSave === $user->roles()->pluck('roles.id')->sort()->values()->all()
        ) {
            return;
        }

        $this->adminNotifications->notifyAdministrators(
            'Roles de usuario actualizados',
            "Se actualizaron los roles de {$user->name}.",
        );
    }
}
