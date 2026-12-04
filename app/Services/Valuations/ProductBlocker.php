<?php

namespace App\Services\Valuations;

use App\Models\ValuationItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ProductBlocker
{
    /**
     * @param  array<int, int>  $companyProductIds
     * @return Collection<int, string>
     */
    public function latestUseDates(int $companyId, int $companyClientId, array $companyProductIds): Collection
    {
        if ($companyProductIds === []) {
            return collect();
        }

        return ValuationItem::query()
            ->join('valuations', 'valuations.id', '=', 'valuation_items.valuation_id')
            ->where('valuations.company_id', $companyId)
            ->where('valuations.company_client_id', $companyClientId)
            ->where('valuations.status', 'saved')
            ->whereIn('valuation_items.company_product_id', $companyProductIds)
            ->groupBy('valuation_items.company_product_id')
            ->selectRaw('valuation_items.company_product_id, MAX(valuations.valued_at) AS latest_valued_at')
            ->pluck('latest_valued_at', 'company_product_id');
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
