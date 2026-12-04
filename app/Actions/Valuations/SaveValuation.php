<?php

namespace App\Actions\Valuations;

use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\ProductUnlock;
use App\Models\User;
use App\Models\Valuation;
use App\Services\Valuations\ProductBlocker;
use App\Services\Valuations\ValuationCalculator;
use Brick\Math\BigDecimal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveValuation
{
    public function __construct(
        private readonly ValuationCalculator $calculator,
        private readonly ProductBlocker $productBlocker,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): Valuation
    {
        Gate::forUser($user)->authorize('create', Valuation::class);

        $validated = Validator::make($data, [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'company_client_id' => ['required', 'integer', 'exists:company_clients,id'],
            'exchange_rate' => ['required', 'numeric', 'decimal:0,6', 'gt:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.company_product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0'],
            'items.*.force_unlock' => ['sometimes', 'boolean'],
            'items.*.unlock_reason' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        $company = Company::query()
            ->where('is_active', true)
            ->findOrFail($validated['company_id']);

        if (! $user->hasCompanyPermission($company, 'valuations.create')) {
            throw new AuthorizationException;
        }

        $client = CompanyClient::query()
            ->where('company_id', $company->id)
            ->findOrFail($validated['company_client_id']);
        $items = collect($validated['items'])->values();
        $companyProductIds = $items->pluck('company_product_id')->map(fn ($id): int => (int) $id)->all();

        return DB::transaction(function () use ($user, $company, $client, $validated, $items, $companyProductIds): Valuation {
            $catalogProducts = $company->catalogProducts()
                ->with('masterProduct')
                ->where('is_active', true)
                ->whereHas('masterProduct', fn ($query) => $query->where('is_active', true))
                ->whereIn('id', $companyProductIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($catalogProducts->count() !== count(array_unique($companyProductIds))) {
                throw ValidationException::withMessages([
                    'items' => 'Uno o más productos no pertenecen al catálogo activo de esta empresa.',
                ]);
            }

            $latestUseDates = $this->productBlocker->latestUseDates(
                $company->id,
                $client->id,
                $companyProductIds,
            );
            $lines = collect();
            $forcedUnlocks = collect();

            foreach ($items as $index => $item) {
                $companyProductId = (int) $item['company_product_id'];
                $companyProduct = $catalogProducts->get($companyProductId);
                $forceUnlock = filter_var($item['force_unlock'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($forceUnlock && ! $user->hasCompanyPermission($company, 'valuations.unlock')) {
                    throw new AuthorizationException;
                }

                $blockedUntil = $this->productBlocker->blockedUntil(
                    $latestUseDates->get($companyProductId),
                    $company->product_block_days,
                );

                if ($blockedUntil !== null && ! $forceUnlock) {
                    throw ValidationException::withMessages([
                        "items.{$index}.company_product_id" => sprintf(
                            'Este producto está bloqueado para este destinatario hasta %s.',
                            $blockedUntil->format('d/m/Y H:i'),
                        ),
                    ]);
                }

                if ($blockedUntil !== null && $forceUnlock) {
                    $reason = trim((string) ($item['unlock_reason'] ?? ''));

                    if (mb_strlen($reason) < 10) {
                        throw ValidationException::withMessages([
                            "items.{$index}.unlock_reason" => 'Indica un motivo de al menos 10 caracteres para desbloquear este producto.',
                        ]);
                    }

                    if (! in_array($companyProduct->currency, ['PEN', 'USD'], true)) {
                        throw ValidationException::withMessages([
                            "items.{$index}.company_product_id" => 'El producto tiene una moneda de catálogo no válida.',
                        ]);
                    }

                    if (BigDecimal::of((string) $companyProduct->price)->compareTo('0') < 0) {
                        throw ValidationException::withMessages([
                            "items.{$index}.company_product_id" => 'El precio del producto no puede ser negativo.',
                        ]);
                    }

                    $forcedUnlocks->push([
                        'company_product_id' => $companyProductId,
                        'previous_valuation_id' => $this->latestValuationId(
                            $company->id,
                            $client->id,
                            $companyProductId,
                        ),
                        'reason' => $reason,
                    ]);
                }

                $lines->push($this->calculator->calculate(
                    $companyProduct,
                    (string) $item['quantity'],
                    (string) $validated['exchange_rate'],
                    (string) $company->tax_rate,
                ));
            }

            $totals = $this->calculator->summarize($lines);
            $valuedAt = now();
            $valuation = Valuation::query()->create([
                'company_id' => $company->id,
                'company_client_id' => $client->id,
                'created_by' => $user->id,
                'client_name' => $client->legal_name,
                'client_tax_id' => $client->tax_id,
                'client_fiscal_address' => $client->fiscal_address,
                'client_delivery_address' => $client->delivery_address,
                'client_email' => $client->email,
                'client_phone' => $client->phone,
                'exchange_rate' => $validated['exchange_rate'],
                'tax_rate' => $company->tax_rate,
                ...$totals,
                'status' => 'saved',
                'valued_at' => $valuedAt,
            ]);

            foreach ($lines as $line) {
                $valuation->items()->create($line);
            }

            foreach ($forcedUnlocks as $forcedUnlock) {
                ProductUnlock::query()->create([
                    'company_id' => $company->id,
                    'company_client_id' => $client->id,
                    'company_product_id' => $forcedUnlock['company_product_id'],
                    'previous_valuation_id' => $forcedUnlock['previous_valuation_id'],
                    'valuation_id' => $valuation->id,
                    'user_id' => $user->id,
                    'reason' => $forcedUnlock['reason'],
                    'unlocked_at' => $valuedAt,
                ]);
            }

            return $valuation;
        });
    }

    private function latestValuationId(int $companyId, int $companyClientId, int $companyProductId): int
    {
        return Valuation::query()
            ->where('company_id', $companyId)
            ->where('company_client_id', $companyClientId)
            ->where('status', 'saved')
            ->whereHas('items', fn ($query) => $query->where('company_product_id', $companyProductId))
            ->latest('valued_at')
            ->orderByDesc('id')
            ->firstOrFail()
            ->id;
    }
}
