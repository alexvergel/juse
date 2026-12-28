<?php

namespace App\Http\Controllers;

use App\Models\ProductUnlockRequest;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ProductUnlockRequestController extends Controller
{
    public function approve(ProductUnlockRequest $unlockRequest): RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAuthorize($user, $unlockRequest)) {
            abort(403);
        }

        if ($unlockRequest->status === 'pending') {
            $unlockRequest->approve($user);

            if ($unlockRequest->requester) {
                $productName = $unlockRequest->companyProduct?->masterProduct?->description ?? 'Producto';

                app(AdminNotificationService::class)->sendToDatabaseImmediately(
                    collect([$unlockRequest->requester]),
                    Notification::make()
                        ->title('Desbloqueo autorizado')
                        ->body("{$user->name} autorizó el desbloqueo de «{$productName}». Ya puedes guardar tu valorización.")
                        ->success(),
                );
            }
        }

        Notification::make()
            ->title('Desbloqueo autorizado')
            ->success()
            ->send();

        return redirect()->route('filament.cotizacion.pages.reportes', ['tab' => 'desbloqueos']);
    }

    public function reject(ProductUnlockRequest $unlockRequest): RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAuthorize($user, $unlockRequest)) {
            abort(403);
        }

        if ($unlockRequest->status === 'pending') {
            $unlockRequest->reject($user);

            if ($unlockRequest->requester) {
                $productName = $unlockRequest->companyProduct?->masterProduct?->description ?? 'Producto';

                app(AdminNotificationService::class)->sendToDatabaseImmediately(
                    collect([$unlockRequest->requester]),
                    Notification::make()
                        ->title('Solicitud de desbloqueo rechazada')
                        ->body("{$user->name} rechazó el desbloqueo de «{$productName}».")
                        ->danger(),
                );
            }
        }

        Notification::make()
            ->title('Solicitud rechazada')
            ->warning()
            ->send();

        return redirect()->route('filament.cotizacion.pages.reportes', ['tab' => 'desbloqueos']);
    }

    private function canAuthorize(User $user, ProductUnlockRequest $unlockRequest): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->supervisedCommercialAreaIds($unlockRequest->company) !== []
            && $user->canViewCommercialRecordFor($unlockRequest->company, (int) $unlockRequest->requested_by);
    }
}
