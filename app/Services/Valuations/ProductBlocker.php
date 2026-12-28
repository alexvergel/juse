<?php

namespace App\Services\Valuations;

use App\Models\ValuationItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductBlocker
{
    // La fecha comercial puede ser anterior al registro. El bloqueo usa el registro real.
    private const USED_AT = 'COALESCE(quotations.created_at, quotations.issued_at, valuations.created_at, valuations.valued_at)';

    private function uses(int $companyId, int $companyClientId, array $companyProductIds): Builder
    {
        return ValuationItem::query()
            ->join('valuations', 'valuations.id', '=', 'valuation_items.valuation_id')
            ->leftJoin('quotations', 'quotations.valuation_id', '=', 'valuations.id')
            ->where('valuations.company_id', $companyId)
            ->where('valuations.company_client_id', $companyClientId)
            ->where('valuations.status', 'saved')
            ->whereIn('valuation_items.company_product_id', $companyProductIds);
    }

    public function latestValuationId(int $companyId, int $companyClientId, int $productId): int
    {
        return $this->uses($companyId, $companyClientId, [$productId])
            ->orderByRaw(self::USED_AT.' DESC')
            ->orderByDesc('valuations.id')
            ->value('valuation_items.valuation_id');
    }

    /**
     * @param  array<int, int>  $companyProductIds
     * @return Collection<int, string>
     */
    public function latestUseDates(int $companyId, int $companyClientId, array $companyProductIds): Collection
    {
        if ($companyProductIds === []) {
            return collect();
        }

        return $this->uses($companyId, $companyClientId, $companyProductIds)
            ->groupBy('valuation_items.company_product_id')
            ->selectRaw('valuation_items.company_product_id, MAX('.self::USED_AT.') AS last_used_at')
            ->pluck('last_used_at', 'company_product_id');
    }

    public function blockedUntil(?string $latestUseDate, int $blockDays): ?CarbonImmutable
    {
        if ($latestUseDate === null) {
            return null;
        }

        $blockedUntil = CarbonImmutable::parse($latestUseDate)->addDays($blockDays);

        return now()->lessThan($blockedUntil) ? $blockedUntil : null;
    }
}
