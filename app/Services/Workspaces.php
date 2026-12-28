<?php

namespace App\Services;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;

class Workspaces
{
    public const LABELS = [
        'administracion' => 'Administración',
        'cotizacion' => 'Cotización',
        'marketing' => 'Marketing',
        'sistemas' => 'Sistemas',
    ];

    public static function last(User $user): ?string
    {
        return Cache::get('workspace:'.$user->getKey());
    }

    public static function remember(User $user, string $id): void
    {
        if (self::last($user) !== $id) {
            Cache::put('workspace:'.$user->getKey(), $id, now()->addDays(30));
        }
    }

    public static function destination(User $user, ?string $preferred): ?string
    {
        foreach (array_unique([$preferred, self::last($user), 'administracion', ...array_keys(self::LABELS)]) as $id) {
            if ($id && ($url = self::url($user, $id))) {
                return $url;
            }
        }

        return null;
    }

    public static function url(User $user, string $id): ?string
    {
        $panel = Filament::getPanels()[$id] ?? null;
        if (! isset(self::LABELS[$id]) || ! $panel || ! $user->canAccessPanel($panel)) {
            return null;
        }

        $route = match ($id) {
            'administracion' => 'filament.administracion.pages.administration-dashboard',
            'marketing' => 'filament.marketing.pages.marketing-dashboard',
            'cotizacion' => self::quotationDestinationRoute($user),
            default => null,
        };

        return $route ? route($route) : ($id === 'cotizacion' ? null : $panel->getUrl());
    }

    private static function quotationDestinationRoute(User $user): ?string
    {
        if ($user->hasAnyCompanyPermission('valuations.view')) {
            return 'filament.cotizacion.resources.valorizaciones.index';
        }

        if ($user->hasAnyCompanyPermission('clients.view')) {
            return 'filament.cotizacion.resources.clientes.index';
        }

        if ($user->hasAnyCompanyPermission('company_catalog.view')) {
            return 'filament.cotizacion.resources.productos.index';
        }

        if ($user->hasAnyCompanyPermission('valuations.create')) {
            return 'filament.cotizacion.resources.valorizaciones.create';
        }

        return null;
    }
}
