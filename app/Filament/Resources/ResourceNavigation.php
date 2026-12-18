<?php

namespace App\Filament\Resources;

class ResourceNavigation
{
    public static function getPreviousPageUrl(string $fallbackUrl): string
    {
        $previousUrl = url()->previous($fallbackUrl);
        $fallbackPath = parse_url($fallbackUrl, PHP_URL_PATH);
        $previousPath = parse_url($previousUrl, PHP_URL_PATH);

        if (! \is_string($fallbackPath) || ! \is_string($previousPath)) {
            return $fallbackUrl;
        }

        $fallbackPath = rtrim($fallbackPath, '/');

        if (
            ($previousPath !== $fallbackPath && ! str_starts_with($previousPath, $fallbackPath.'/'))
            || $previousPath === request()->getPathInfo()
        ) {
            return $fallbackUrl;
        }

        $query = parse_url($previousUrl, PHP_URL_QUERY);

        if (\is_string($query) && $query !== '') {
            $previousPath .= '?'.$query;
        }

        return request()->getSchemeAndHttpHost().$previousPath;
    }
}
