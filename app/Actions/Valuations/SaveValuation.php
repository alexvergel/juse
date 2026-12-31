<?php

namespace App\Actions\Valuations;

use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\ProductUnlock;
use App\Models\ProductUnlockRequest;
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
            'valued_at' => ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'company_client_id' => ['required', 'integer', 'exists:company_clients,id'],
            'exchange_rate' => ['required', 'numeric', 'decimal:0,6', 'gt:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.company_product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0'],
            'items.*.force_unlock' => ['sometimes', 'boolean'],
            'items.*.unlock_reason' => ['nullable', 'string', 'max:2000'],
            'items.*.spare_parts' => ['nullable', 'array'],
            'items.*.spare_parts.*.company_product_id' => ['required', 'integer', 'distinct'],
            'items.*.spare_parts.*.quantity' => ['required', 'numeric', 'decimal:0,4', 'gt:0'],
            'items.*.spare_parts.*.force_unlock' => ['sometimes', 'boolean'],
            'items.*.spare_parts.*.unlock_reason' => ['nullable', 'string', 'max:2000'],
        ], [
            'exchange_rate.required' => 'El administrador debe configurar el tipo de cambio en Configuración antes de crear una valorización.',
        ])->validate();

        $company = Company::query()
            ->where('is_active', true)
            ->findOrFail($validated['company_id']);

        if (! $user->hasCompanyPermission($company, 'valuations.create')) {
            throw new AuthorizationException;
        }

        $client = CompanyClient::query()
            ->where('company_id', $company->id)
            ->with('masterClient')
            ->findOrFail($validated['company_client_id']);
        $masterClient = $client->masterClient;

        if (! $masterClient instanceof MasterClient) {
            throw ValidationException::withMessages([
                'company_client_id' => 'El cliente seleccionado no está asociado a un registro maestro.',
            ]);
        }

        $items = collect();

        foreach ($validated['items'] as $index => $item) {
            $items->push([
                ...$item,
                'validation_path' => "items.{$index}",
                'parent_company_product_id' => null,
            ]);

            foreach ($item['spare_parts'] ?? [] as $sparePartIndex => $sparePart) {
                $items->push([
                    ...$sparePart,
                    'validation_path' => "items.{$index}.spare_parts.{$sparePartIndex}",
                    'parent_company_product_id' => (int) $item['company_product_id'],
                ]);
            }
        }

        $companyProductIds = $items->pluck('company_product_id')->map(fn ($id): int => (int) $id)->all();

        if (count($companyProductIds) !== count(array_unique($companyProductIds))) {
            throw ValidationException::withMessages([
                'items' => 'No repitas productos o repuestos en la misma valorización.',
            ]);
        }

        return DB::transaction(function () use ($user, $company, $client, $masterClient, $validated, $items, $companyProductIds): Valuation {
            $catalogProducts = $company->catalogProducts()
                ->with('masterProduct.spareParts')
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

            foreach ($items as $item) {
                $companyProductId = (int) $item['company_product_id'];
                $companyProduct = $catalogProducts->get($companyProductId);
                $validationPath = $item['validation_path'];
                $forceUnlock = filter_var($item['force_unlock'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $parentCompanyProductId = $item['parent_company_product_id'];

                if ($parentCompanyProductId === null && $companyProduct->masterProduct->type !== 'product') {
                    throw ValidationException::withMessages([
                        "{$validationPath}.company_product_id" => 'Selecciona un producto como línea principal.',
                    ]);
                }

                if ($parentCompanyProductId !== null) {
                    $parentCompanyProduct = $catalogProducts->get($parentCompanyProductId);
                    $isAssociatedSparePart = $parentCompanyProduct instanceof CompanyProduct
                        && $parentCompanyProduct->masterProduct->type === 'product'
                        && $companyProduct->masterProduct->type === 'spare_part'
                        && $parentCompanyProduct->masterProduct->spareParts->contains(
                            'id',
                            $companyProduct->master_product_id,
                        );

                    if (! $isAssociatedSparePart) {
                        throw ValidationException::withMessages([
                            "{$validationPath}.company_product_id" => 'El repuesto no está asociado al producto seleccionado.',
                        ]);
                    }
                }

                $blockedUntil = $this->productBlocker->blockedUntil(
                    $latestUseDates->get($companyProductId),
                    $company->product_block_days,
                );

                $approvedRequest = $blockedUntil !== null
                    ? ProductUnlockRequest::query()
                        ->approvedUnconsumed()
                        ->where('company_id', $company->id)
                        ->where('company_client_id', $client->id)
                        ->where('company_product_id', $companyProductId)
                        ->where('requested_by', $user->id)
                        ->latest('responded_at')
                        ->lockForUpdate()
                        ->first()
                    : null;

                if ($blockedUntil !== null && ! $forceUnlock && ! $approvedRequest instanceof ProductUnlockRequest) {
                    throw ValidationException::withMessages([
                        "{$validationPath}.company_product_id" => sprintf(
                            'Este producto está bloqueado para este destinatario hasta %s.',
                            $blockedUntil->format('d/m/Y H:i'),
                        ),
                    ]);
                }

                if ($blockedUntil !== null && ($forceUnlock || $approvedRequest instanceof ProductUnlockRequest)) {
                    $reason = $forceUnlock
                        ? trim((string) ($item['unlock_reason'] ?? ''))
                        : trim((string) $approvedRequest->reason);

                    if (mb_strlen($reason) < 10) {
                        throw ValidationException::withMessages([
                            "{$validationPath}.unlock_reason" => 'Indica un motivo de al menos 10 caracteres para desbloquear este producto.',
                        ]);
                    }

                    if (! in_array($companyProduct->currency, ['PEN', 'USD'], true)) {
                        throw ValidationException::withMessages([
                            "{$validationPath}.company_product_id" => 'El producto tiene una moneda de catálogo no válida.',
                        ]);
                    }

                    if (BigDecimal::of((string) $companyProduct->price)->compareTo('0') < 0) {
                        throw ValidationException::withMessages([
                            "{$validationPath}.company_product_id" => 'El precio del producto no puede ser negativo.',
                        ]);
                    }

                    $forcedUnlocks->push([
                        'company_product_id' => $companyProductId,
                        'previous_valuation_id' => $this->productBlocker->latestValuationId(
                            $company->id,
                            $client->id,
                            $companyProductId,
                        ),
                        'reason' => $reason,
                        'request_id' => $approvedRequest?->id,
                    ]);
                }

                $line = $this->calculator->calculate(
                    $companyProduct,
                    (string) $item['quantity'],
                    (string) $validated['exchange_rate'],
                    (string) $company->tax_rate,
                );

                if ($parentCompanyProductId !== null) {
                    $parentCompanyProduct = $catalogProducts->get($parentCompanyProductId);
                    $line['product_description'] = sprintf(
                        'Repuesto para %s: %s',
                        $parentCompanyProduct->masterProduct->description,
                        $line['product_description'],
                    );
                }

                $lines->push($line);
            }

            $totals = $this->calculator->summarize($lines);
            $registeredAt = now();
            $valuedAt = $registeredAt->copy();
            if (isset($validated['valued_at'])) {
                $valuedAt->setDateFrom($validated['valued_at']);
            }

            $valuation = Valuation::query()->create([
                'company_id' => $company->id,
                'company_client_id' => $client->id,
                'created_by' => $user->id,
                'client_name' => $masterClient->legal_name,
                'client_tax_id' => $masterClient->tax_id,
                'client_fiscal_address' => $masterClient->fiscal_address,
                'client_delivery_address' => $client->delivery_address,
                'client_email' => $masterClient->email,
                'client_phone' => $masterClient->phone,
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
                    'unlocked_at' => $registeredAt,
                ]);

                if ($forcedUnlock['request_id'] !== null) {
                    ProductUnlockRequest::query()
                        ->whereKey($forcedUnlock['request_id'])
                        ->update(['consumed_by_valuation_id' => $valuation->id]);
                }
            }

            return $valuation;
        });
    }
}
