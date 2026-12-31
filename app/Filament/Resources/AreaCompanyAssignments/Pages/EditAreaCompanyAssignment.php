<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use App\Models\Area;
use App\Services\AdminNotificationService;
use Filament\Resources\Pages\EditRecord;

class EditAreaCompanyAssignment extends EditRecord
{
    use ChecksConcurrentEdits {
        afterSave as protected refreshEditVersion;
    }

    protected static string $resource = AreaCompanyAssignmentResource::class;

    protected AdminNotificationService $adminNotifications;

    public function boot(AdminNotificationService $adminNotifications): void
    {
        $this->adminNotifications = $adminNotifications;
    }

    protected function afterSave(): void
    {
        $this->refreshEditVersion();

        $area = $this->getRecord();

        if ($area instanceof Area) {
            $this->adminNotifications->notifyAdministrators(
                'Empresas vinculadas a un área actualizadas',
                "Se actualizaron las empresas asignadas al área {$area->nombre}.",
            );
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
