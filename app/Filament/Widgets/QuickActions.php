<?php

namespace App\Filament\Widgets;

use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class QuickActions extends Widget
{
    protected int|string|array $columnSpan = ['default' => 12, 'xl' => 4];

    protected static ?int $sort = 1;

    protected string $view = 'filament.widgets.quick-actions';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && (
            $user->can('create', Valuation::class)
            || $user->can('viewAny', Quotation::class)
            || $user->can('viewAny', CompanyClient::class)
            || $user->can('viewAny', CompanyProduct::class)
        );
    }
}
