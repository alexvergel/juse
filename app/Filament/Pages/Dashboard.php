<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Resumen de operaciones';

    protected static ?string $navigationLabel = 'Inicio';

    public function getColumns(): int|array
    {
        return 12;
    }
}
