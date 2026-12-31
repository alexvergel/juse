<?php

namespace App\Actions\Valuations;

use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\ProductUnlockRequest;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RequestProductUnlock
{
    public function handle(
        User $requester,
        int $companyId,
        int $companyClientId,
        int $companyProductId,
        string $reason,
    ): ProductUnlockRequest {
        $validated = Validator::make([
            'reason' => trim($reason),
        ], [
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'reason.required' => 'Escribe el motivo del desbloqueo.',
            'reason.min' => 'El motivo debe tener al menos 10 caracteres.',
        ])->validate();

        $company = Company::query()->where('is_active', true)->findOrFail($companyId);

        if (! $requester->hasCompanyPermission($company, 'valuations.create')) {
            throw new AuthorizationException;
        }

        $client = CompanyClient::query()
            ->where('company_id', $company->id)
            ->with('masterClient')
            ->findOrFail($companyClientId);

        $product = CompanyProduct::query()
            ->where('company_id', $company->id)
            ->with('masterProduct')
            ->findOrFail($companyProductId);

        $request = DB::transaction(function () use ($company, $client, $product, $requester, $validated): ProductUnlockRequest {
            CompanyProduct::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            return ProductUnlockRequest::query()->updateOrCreate(
                [
                    'company_id' => $company->id,
                    'company_client_id' => $client->id,
                    'company_product_id' => $product->id,
                    'requested_by' => $requester->id,
                    'status' => 'pending',
                ],
                [
                    'reason' => $validated['reason'],
                ],
            );
        });

        $supervisors = $this->supervisorsFor($company, $requester);

        if ($supervisors->isNotEmpty()) {
            $productName = $product->masterProduct?->description ?? 'Producto';
            $clientName = $client->masterClient?->legal_name ?? 'Cliente';

            $notification = Notification::make()
                ->title('Solicitud de desbloqueo')
                ->body("{$requester->name} solicita desbloquear «{$productName}» para {$clientName}. Motivo: {$request->reason}")
                ->warning()
                ->actions([
                    Action::make('authorize')
                        ->label('Autorizar desbloqueo')
                        ->button()
                        ->url(route('cotizacion.unlock-requests.approve', $request))
                        ->markAsRead(),
                ]);

            app(AdminNotificationService::class)->sendToDatabaseImmediately($supervisors, $notification);
        }

        return $request;
    }

    /**
     * @return Collection<int, User>
     */
    private function supervisorsFor(Company $company, User $requester): Collection
    {
        $areaIds = $company->areas()->pluck('areas.id');

        $supervisors = User::query()
            ->where('is_approved', true)
            ->whereNull('suspended_at')
            ->whereKeyNot($requester->id)
            ->whereHas('roles', function ($roleQuery) use ($areaIds): void {
                $roleQuery->where('guard_name', 'web')
                    ->whereIn('area_id', $areaIds)
                    ->whereHas('permissions', fn ($permQuery) => $permQuery->whereIn('name', [
                        'valuations.unlock_approve',
                        'valuations.view_team',
                        'valuations.unlock',
                    ]));
            })
            ->get();

        if ($supervisors->isNotEmpty()) {
            return $supervisors;
        }

        return User::query()
            ->role('super_admin')
            ->whereKeyNot($requester->id)
            ->get();
    }
}
