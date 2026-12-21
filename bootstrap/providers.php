<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdministrationPanelProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\MarketingPanelProvider;
use App\Providers\Filament\SistemasPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    AdministrationPanelProvider::class,
    MarketingPanelProvider::class,
    SistemasPanelProvider::class,
];
