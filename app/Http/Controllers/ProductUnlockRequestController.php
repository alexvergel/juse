<?php

namespace App\Http\Controllers;

use App\Models\ProductUnlockRequest;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductUnlockRequestController extends Controller
{
    public function approve(ProductUnlockRequest $unlockRequest): RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAuthorize($user, $unlockRequest)) {
            abort(403);
        }

        $handledNow = DB::transaction(function () use ($user, $unlockRequest): bool {
            $locked = ProductUnlockRequest::query()->lockForUpdate()->findOrFail($unlockRequest->getKey());

            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->approve($user);

            return true;
        });

        if ($handledNow) {
            $unlockRequest->refresh();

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

            Notification::make()
                ->title('Desbloqueo autorizado')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Esta solicitud ya fue atendida')
                ->body('Otro encargado ya procesó esta solicitud anteriormente.')
                ->warning()
                ->send();
        }

        return redirect()->route('filament.cotizacion.pages.reportes', ['tab' => 'desbloqueos']);
    }

    public function reject(ProductUnlockRequest $unlockRequest): RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canAuthorize($user, $unlockRequest)) {
            abort(403);
        }

        $handledNow = DB::transaction(function () use ($user, $unlockRequest): bool {
            $locked = ProductUnlockRequest::query()->lockForUpdate()->findOrFail($unlockRequest->getKey());

            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->reject($user);

            return true;
        });

        if ($handledNow) {
            $unlockRequest->refresh();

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

            Notification::make()
                ->title('Solicitud rechazada')
                ->warning()
                ->send();
        } else {
            Notification::make()
                ->title('Esta solicitud ya fue atendida')
                ->body('Otro encargado ya procesó esta solicitud anteriormente.')
                ->warning()
                ->send();
        }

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
