<?php

namespace App\Filament\Marketing\Pages;

use App\Filament\Pages\WorkspaceDashboard;
use App\Models\User;
use App\Models\WorkspaceRecord;
use Filament\Facades\Filament;

class MarketingDashboard extends WorkspaceDashboard
{
    protected const PANEL = 'marketing';

    protected const TABS = WorkspaceRecord::MARKETING;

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
