<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AdminNotificationService
{
    private int $recordNotificationSuppressionDepth = 0;

    public function withoutRecordNotifications(\Closure $operation): mixed
    {
        $this->recordNotificationSuppressionDepth++;

        try {
            return $operation();
        } finally {
            $this->recordNotificationSuppressionDepth--;
        }
    }

    public function notifyRecordChange(Model $record, string $event): void
    {
        if (
            $this->recordNotificationSuppressionDepth > 0
            || Filament::getCurrentPanel()?->getId() !== 'administracion'
        ) {
            return;
        }

        if (
            $record instanceof User
            && $event === 'updated'
            && array_diff(array_keys($record->getChanges()), ['updated_at']) === []
        ) {
            return;
        }

        $entity = $this->entityLabel($record);
        $verb = match ($event) {
            'created' => 'agregado',
            'updated' => 'actualizado',
            'deleted', 'forceDeleted' => 'eliminado',
            'restored' => 'restaurado',
            default => null,
        };

        if ($verb === null) {
            return;
        }

        if (
            $record instanceof Company
            || $record instanceof Area
            || $record instanceof CompanyClient
            || $record instanceof CompanyProduct
            || $record instanceof MasterClient
            || $record instanceof CompanyMembership
        ) {
            $verb = match ($event) {
                'created' => 'agregada',
                'updated' => 'actualizada',
                'deleted', 'forceDeleted' => 'eliminada',
                'restored' => 'restaurada',
                default => $verb,
            };
        }

        if ($record instanceof User && $record->wasChanged('is_approved') && $record->is_approved) {
            $this->notifyAdministrators(
                'Acceso de empleado aprobado',
                "{$record->name} ya puede ingresar al sistema.",
            );

            return;
        }

        if ($record instanceof User && $record->wasChanged('suspended_at')) {
            $accessState = $record->suspended_at ? 'suspendido' : 'reactivado';

            $this->notifyAdministrators(
                'Acceso de empleado actualizado',
                "{$record->name} fue {$accessState}.",
            );

            return;
        }

        $this->notifyAdministrators(
            Str::ucfirst("{$entity} {$verb}"),
            $this->recordDescription($record),
        );
    }

    public function notifyAdministrators(string $title, string $body): void
    {
        if (Filament::getCurrentPanel()?->getId() !== 'administracion') {
            return;
        }

        $administrators = User::query()->role('super_admin')->get();

        if ($administrators->isEmpty()) {
            return;
        }

        $this->sendToDatabaseImmediately(
            $administrators,
            Notification::make()
                ->title($title)
                ->body($body),
        );
    }

    public function sendToDatabaseImmediately(Collection $recipients, Notification $notification): void
    {
        $databaseNotification = $notification->toDatabase()->onConnection('sync');

        foreach ($recipients as $recipient) {
            $recipient->notify($databaseNotification);
        }
    }

    private function entityLabel(Model $record): string
    {
        return match (true) {
            $record instanceof Company => 'Empresa',
            $record instanceof Area => 'Área',
            $record instanceof User => 'Usuario',
            $record instanceof MasterClient => 'Cliente',
            $record instanceof CompanyClient => 'Asignación de cliente',
            $record instanceof MasterProduct => 'Producto',
            $record instanceof CompanyProduct => 'Asignación de producto',
            $record instanceof CompanyMembership => 'Acceso a empresa',
            $record instanceof Role => 'Rol',
            default => 'Registro',
        };
    }

    private function recordDescription(Model $record): string
    {
        return match (true) {
            $record instanceof Company => $this->formatNameAndTaxId($record->legal_name, $record->tax_id),
            $record instanceof Area => (string) $record->nombre,
            $record instanceof User => "{$record->name} · {$record->email}",
            $record instanceof MasterClient => $this->formatNameAndTaxId($record->legal_name, $record->tax_id),
            $record instanceof CompanyClient => $this->companyClientDescription($record),
            $record instanceof MasterProduct => trim("{$record->code} · {$record->description}", ' ·'),
            $record instanceof CompanyProduct => $this->companyProductDescription($record),
            $record instanceof CompanyMembership => $this->companyMembershipDescription($record),
            $record instanceof Role => (string) $record->display_name,
            default => 'Registro #'.$record->getKey(),
        };
    }

    private function formatNameAndTaxId(?string $name, ?string $taxId): string
    {
        return collect([$name, filled($taxId) ? "RUC {$taxId}" : null])
            ->filter()
            ->join(' · ');
    }

    private function companyClientDescription(CompanyClient $record): string
    {
        $record->loadMissing(['company', 'masterClient']);

        return collect([
            $record->masterClient?->legal_name,
            $record->company?->legal_name,
        ])->filter()->join(' · ');
    }

    private function companyProductDescription(CompanyProduct $record): string
    {
        $record->loadMissing(['company', 'masterProduct']);

        return collect([
            $record->masterProduct?->description,
            $record->company?->legal_name,
        ])->filter()->join(' · ');
    }

    private function companyMembershipDescription(CompanyMembership $record): string
    {
        $record->loadMissing(['company', 'user']);

        return collect([
            $record->user?->name,
            $record->company?->legal_name,
        ])->filter()->join(' · ');
    }
}
