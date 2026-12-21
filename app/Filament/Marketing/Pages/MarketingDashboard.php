<?php

namespace App\Filament\Marketing\Pages;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;

class MarketingDashboard extends BaseDashboard
{
    protected static ?string $title = 'Marketing';

    protected static ?string $navigationLabel = 'Marketing';

    protected string $view = 'filament.marketing.pages.marketing-dashboard';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();
        $panel = Filament::getPanel('marketing', isStrict: false);

        return $user instanceof User
            && $panel !== null
            && $user->canAccessPanel($panel);
    }
}
