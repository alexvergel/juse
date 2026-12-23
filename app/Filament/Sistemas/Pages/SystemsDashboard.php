<?php

namespace App\Filament\Sistemas\Pages;

use App\Filament\Pages\WorkspaceDashboard;
use App\Models\User;
use App\Models\WorkspaceRecord;
use Filament\Facades\Filament;

class SystemsDashboard extends WorkspaceDashboard
{
    protected const PANEL = 'sistemas';

    protected const TABS = WorkspaceRecord::SYSTEMS;

    protected static ?string $title = 'Sistemas';

    protected static ?string $navigationLabel = 'Sistemas';

    protected string $view = 'filament.sistemas.pages.systems-dashboard';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();
        $panel = Filament::getPanel('sistemas', isStrict: false);

        return $user instanceof User
            && $panel !== null
            && $user->canAccessPanel($panel);
    }
}
