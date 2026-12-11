<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Models\MasterProduct;
use Filament\Widgets\Widget;

use function Filament\Support\original_request;

class MasterProductRubrosOverview extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.master-product-rubros-overview';

    public ?string $currentGrouping = null;

    /**
     * @var array<string, mixed>
     */
    public ?array $currentFilters = null;

    public ?string $currentSearch = null;

    public ?string $currentSort = null;

    public ?string $currentTab = null;

    /**
     * @return array{
     *     categories: array<int, array{rubro: ?string, label: string, count: int, url: string}>,
     *     selectedRubro: ?string
     * }
     */
    protected function getViewData(): array
    {
        $counts = MasterProduct::query()
            ->select('rubro')
            ->selectRaw('COUNT(*) AS products_count')
            ->groupBy('rubro')
            ->pluck('products_count', 'rubro')
            ->all();

        $categories = [[
            'rubro' => null,
            'label' => 'Todos',
            'count' => (int) array_sum($counts),
            'url' => $this->getCategoryUrl(null),
        ]];

        foreach (MasterProduct::RUBROS as $rubro => $label) {
            $categories[] = [
                'rubro' => $rubro,
                'label' => $label,
                'count' => (int) ($counts[$rubro] ?? 0),
                'url' => $this->getCategoryUrl($rubro),
            ];
        }

        $selectedRubro = data_get($this->getCurrentFilters(), 'rubro.value');

        return [
            'categories' => $categories,
            'selectedRubro' => is_string($selectedRubro) && array_key_exists($selectedRubro, MasterProduct::RUBROS)
                ? $selectedRubro
                : null,
        ];
    }

    private function getCategoryUrl(?string $rubro): string
    {
        $query = original_request()->query();
        $filters = $this->getCurrentFilters();

        if ($rubro === null) {
            unset($filters['rubro']);
        } else {
            $filters['rubro'] = ['value' => $rubro];
        }

        if ($filters === []) {
            unset($query['filters']);
        } else {
            $query['filters'] = $filters;
        }

        foreach ([
            'search' => $this->currentSearch,
            'sort' => $this->currentSort,
            'grouping' => $this->currentGrouping,
            'tab' => $this->currentTab,
        ] as $key => $value) {
            if ($value !== null && filled($value)) {
                $query[$key] = $value;
            } else {
                unset($query[$key]);
            }
        }

        unset($query['page']);

        return MasterProductResource::getUrl('index', $query);
    }

    /**
     * @return array<string, mixed>
     */
    private function getCurrentFilters(): array
    {
        if ($this->currentFilters !== null) {
            return $this->currentFilters;
        }

        $filters = original_request()->query('filters', []);

        return is_array($filters) ? $filters : [];
    }
}
