<?php

namespace App\Filament\Sistemas\Pages;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;

class SystemsDashboard extends BaseDashboard
{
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
