<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;

class CommercialReports extends Page
{
    protected static ?string $slug = 'reports';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Reportes';

    protected static string|\UnitEnum|null $navigationGroup = 'Cotización';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Reportes comerciales';

    protected string $view = 'filament.pages.commercial-reports';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', Valuation::class);
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();
        $monthlyValuations = Valuation::query()
            ->visibleTo($user)
            ->whereBetween('valued_at', [$startOfMonth, $endOfMonth]);
        $monthlyQuotations = Quotation::query()
            ->visibleTo($user)
            ->whereBetween('issued_at', [$startOfMonth, $endOfMonth]);

        return [
            'valuationCount' => (clone $monthlyValuations)->count(),
            'valuationTotalPen' => (clone $monthlyValuations)->sum('total_pen'),
            'quotationCount' => (clone $monthlyQuotations)->count(),
            'recentValuations' => Valuation::query()
                ->visibleTo($user)
                ->with(['company', 'creator'])
                ->latest('valued_at')
                ->limit(6)
                ->get(),
            'recentQuotations' => Quotation::query()
                ->visibleTo($user)
                ->with(['company', 'valuation', 'creator'])
                ->latest('issued_at')
                ->limit(6)
                ->get(),
            'valuationListUrl' => ValuationResource::getUrl('index'),
            'quotationListUrl' => QuotationResource::getUrl('index'),
        ];
    }
}
