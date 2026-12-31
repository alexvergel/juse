<?php

namespace App\Filament\Resources\Valuations\Schemas;

use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\ProductUnlockRequest;
use App\Models\User;
use App\Services\Valuations\ProductBlocker;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;

/** Lecturas del formulario, descartadas al terminar la petición de Livewire. */
final class ValuationFormQueries
{
    private array $values = [];

    private array $products = [];

    private array $dates = [];

    private array $requests = [];

    private function __construct(private readonly User $user) {}

    public static function current(): self
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User, 403);
        $attributes = request()->attributes;
        $key = self::class.':'.$user->getKey();
        if (! $attributes->has($key)) {
            $attributes->set($key, new self($user));
        }

        return $attributes->get($key);
    }

    public function remember(array $ids, Closure $read): mixed
    {
        $key = serialize($ids);
        if (! array_key_exists($key, $this->values)) {
            $this->values[$key] = $read();
        }

        return $this->values[$key];
    }

    public function company(int $id): ?Company
    {
        return $this->remember(['company', $id], function () use ($id) {
            $company = Company::where('is_active', true)->find($id);

            return $company && $this->user->hasCompanyPermission($company, 'valuations.create') ? $company : null;
        });
    }

    public function prepare(array $data): void
    {
        $company = $this->company((int) $data['company_id']);
        if (! $company) {
            return;
        }

        $ids = [];
        foreach ((array) ($data['items'] ?? []) as $item) {
            $ids[] = $item['company_product_id'] ?? null;
            foreach ((array) ($item['spare_parts'] ?? []) as $part) {
                $ids[] = $part['company_product_id'] ?? null;
            }
        }
        $ids = array_unique(array_map('intval', array_filter($ids, 'is_numeric')));
        if (! $ids) {
            return;
        }

        $this->loadProducts($company, $ids);
        $client = (int) ($data['company_client_id'] ?? 0);
        if ($client) {
            $this->latestUseDates($company->id, $client, $ids);
            $this->loadRequests($company->id, $client, $ids);
        }
    }

    private function loadProducts(Company $company, array $ids): void
    {
        $missing = array_diff($ids, array_keys($this->products[$company->id] ?? []));
        if (! $missing) {
            return;
        }
        $products = $company->catalogProducts()->whereIn('id', $missing)->where('is_active', true)
            ->whereHas('masterProduct', fn ($q) => $q->where('is_active', true))
            ->with(['masterProduct' => fn ($query) => $query->withExists([
                'spareParts as has_active_parts' => fn ($q) => $q->where('is_active', true),
                'spareParts as has_assigned_parts' => fn ($q) => $q->where('is_active', true)
                    ->where('type', 'spare_part')
                    ->whereHas('companyCatalogEntries', fn ($entries) => $entries->where('company_id', $company->id)->where('is_active', true)),
            ])])->get()->keyBy('id');

        foreach ($missing as $id) {
            $this->products[$company->id][$id] = $products->get($id);
        }
    }

    public function product(Company $company, int $id): ?CompanyProduct
    {
        if (! array_key_exists($id, $this->products[$company->id] ?? [])) {
            $this->loadProducts($company, [$id]);
        }

        return $this->products[$company->id][$id];
    }

    public function latestUseDates(int $company, int $client, array $ids): Collection
    {
        $key = "$company:$client";
        $missing = array_diff($ids, array_keys($this->dates[$key] ?? []));
        if ($missing) {
            $dates = app(ProductBlocker::class)->latestUseDates($company, $client, $missing);
            foreach ($missing as $id) {
                $this->dates[$key][$id] = $dates->get($id);
            }
        }

        return collect($this->dates[$key] ?? []);
    }

    private function loadRequests(int $company, int $client, array $ids): void
    {
        $pending = ProductUnlockRequest::query()
            ->where('company_id', $company)->where('company_client_id', $client)
            ->whereIn('company_product_id', $ids)->where('requested_by', $this->user->id)
            ->whereNull('consumed_by_valuation_id')->whereIn('status', ['pending', 'approved'])
            ->with('approver:id,first_names,paternal_surname')->latest('id')->get()->groupBy('company_product_id');

        foreach ($ids as $id) {
            $this->requests["$company:$client:$id"] = $pending->get($id, collect());
        }
    }

    public function requests(int $company, int $client, int $product): Collection
    {
        $key = "$company:$client:$product";
        if (! isset($this->requests[$key])) {
            $this->loadRequests($company, $client, [$product]);
        }

        return $this->requests[$key];
    }
}
