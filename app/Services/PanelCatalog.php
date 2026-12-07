<?php

namespace App\Services;

use Filament\Facades\Filament;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

class PanelCatalog
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (Filament::getPanels() as $panel) {
            $panelId = $panel->getId();
            $brandName = $panel->getBrandName();

            $options[$panelId] = $brandName instanceof Htmlable
                ? Str::headline($panelId)
                : $brandName;
        }

        return $options;
    }

    /**
     * @param  list<string>|null  $panelIds
     */
    public static function labels(?array $panelIds): string
    {
        $options = self::options();

        return collect($panelIds ?? [])
            ->map(fn (string $panelId): string => $options[$panelId] ?? Str::headline($panelId))
            ->join(', ');
    }

    /**
     * @param  list<string>|null  $panelIds
     */
    public static function hasAvailablePanel(?array $panelIds): bool
    {
        return array_intersect(array_keys(self::options()), $panelIds ?? []) !== [];
    }
}
