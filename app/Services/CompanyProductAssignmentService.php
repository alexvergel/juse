<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyProductAssignmentService
{
    /**
     * @return array<string, int>
     */
    public function availableCountsByRubro(Company $company): array
    {
        return $this->availableProductsQuery($company)
            ->select('rubro')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('rubro')
            ->pluck('total', 'rubro')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * @return EloquentCollection<int, MasterProduct>
     */
    public function generateSelection(Company $company, string $rubro, int $quantity): EloquentCollection
    {
        if (! array_key_exists($rubro, MasterProduct::RUBROS)) {
            throw ValidationException::withMessages([
                'rubro' => 'Selecciona un rubro válido.',
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'La cantidad debe ser al menos 1.',
            ]);
        }

        $products = $this->availableProductsQuery($company)
            ->where('rubro', $rubro)
            ->get(['id', 'rubro', 'family', 'code', 'description', 'price_pen', 'unit_of_measure']);

        if ($products->count() < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Solo hay '.$products->count().' productos disponibles para esta empresa y rubro.',
            ]);
        }

        $familyBuckets = $products
            ->groupBy(static function (MasterProduct $product): string {
                $family = trim((string) $product->family);

                return $family === '' ? '__sin_familia__' : mb_strtolower($family);
            })
            ->map(static fn (Collection $familyProducts): Collection => $familyProducts->shuffle()->values());

        $familyKeys = $familyBuckets->keys()->shuffle()->values()->all();
        $selection = new EloquentCollection;

        while ($selection->count() < $quantity && $familyKeys !== []) {
            $remainingFamilyKeys = [];

            foreach ($familyKeys as $familyKey) {
                $familyProducts = $familyBuckets->get($familyKey);

                if ($familyProducts->isNotEmpty()) {
                    $selection->push($familyProducts->shift());
                }

                if ($familyProducts->isNotEmpty()) {
                    $remainingFamilyKeys[] = $familyKey;
                }

                if ($selection->count() === $quantity) {
                    break;
                }
            }

            $familyKeys = $remainingFamilyKeys;
        }

        return $selection;
    }

    /**
     * @param  list<int>  $productIds
     * @return EloquentCollection<int, MasterProduct>
     */
    public function previewProducts(Company $company, string $rubro, array $productIds): EloquentCollection
    {
        if ($productIds === []) {
            return new EloquentCollection;
        }

        $positions = array_flip($productIds);

        return $this->availableProductsQuery($company)
            ->where('rubro', $rubro)
            ->whereKey($productIds)
            ->get(['id', 'rubro', 'family', 'code', 'description', 'price_pen', 'unit_of_measure'])
            ->sortBy(static fn (MasterProduct $product): int => $positions[$product->getKey()] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @param  list<int>  $productIds
     */
    public function assign(Company $company, string $rubro, array $productIds): int
    {
        if ($productIds === [] || count(array_unique($productIds)) !== count($productIds)) {
            throw ValidationException::withMessages([
                'previewProductIds' => 'Genera una selección nueva antes de asignar los productos.',
            ]);
        }

        return DB::transaction(function () use ($company, $rubro, $productIds): int {
            $products = $this->previewProducts($company, $rubro, $productIds);

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'previewProductIds' => 'Algunos productos ya no están disponibles. Genera una nueva selección y revísala antes de asignar.',
                ]);
            }

            foreach ($products as $product) {
                CompanyProduct::query()->create([
                    'company_id' => $company->getKey(),
                    'master_product_id' => $product->getKey(),
                    'price' => $product->price_pen,
                    'currency' => 'PEN',
                    'is_active' => true,
                ]);
            }

            return $products->count();
        });
    }

    /**
     * @return Builder<MasterProduct>
     */
    private function availableProductsQuery(Company $company): Builder
    {
        return MasterProduct::query()
            ->where('type', 'product')
            ->where('is_active', true)
            ->whereNotNull('price_pen')
            ->whereDoesntHave(
                'companyCatalogEntries',
                fn (Builder $query): Builder => $query->where('company_id', $company->getKey()),
            );
    }
}
