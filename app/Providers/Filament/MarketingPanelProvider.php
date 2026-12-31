<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Marketing\Pages\MarketingClientsPage;
use App\Filament\Marketing\Pages\MarketingCompaniesPage;
use App\Filament\Marketing\Pages\MarketingDashboard;
use App\Filament\Marketing\Pages\MarketingFormatsPage;
use App\Http\Middleware\RememberWorkspace;
use Filament\Actions\Action;
use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MarketingPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('marketing')
            ->path('marketing')
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/quotation/theme.css')
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            ->spa()
            ->spaUrlExceptions(fn (): array => [route('home')])
            ->topbar()
            ->topNavigation()
            ->themeSwitcher(false)
            ->collapsibleNavigationGroups(false)
            ->login(Login::class)
            ->loginRouteSlug('iniciar-sesion')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->brandName('JUNOVA · Marketing')
            ->colors([
                'primary' => Color::Violet,
            ])
            ->navigation(fn (NavigationBuilder $navigation): NavigationBuilder => $navigation->groups([
                NavigationGroup::make()->items([
                    NavigationItem::make('Resumen')
                        ->key(MarketingDashboard::class)
                        ->icon(Heroicon::OutlinedHomeModern)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.marketing.pages.marketing-dashboard'))
                        ->url(fn (): string => MarketingDashboard::getUrl())
                        ->sort(1),
                    NavigationItem::make('Empresas')
                        ->key(MarketingCompaniesPage::class)
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.marketing.pages.empresas'))
                        ->url(fn (): string => MarketingCompaniesPage::getUrl())
                        ->sort(2),
                    NavigationItem::make('Clientes')
                        ->key(MarketingClientsPage::class)
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.marketing.pages.clientes'))
                        ->url(fn (): string => MarketingClientsPage::getUrl())
                        ->sort(3),
                    NavigationItem::make('Formatos')
                        ->key(MarketingFormatsPage::class)
                        ->icon(Heroicon::OutlinedTableCells)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.marketing.pages.formatos'))
                        ->url(fn (): string => MarketingFormatsPage::getUrl())
                        ->sort(4),
                ]),
                NavigationGroup::make()->items([
                    NavigationItem::make('Volver a JUNOVA')
                        ->label('Volver a JUNOVA')
                        ->icon(Heroicon::OutlinedHome)
                        ->extraAttributes(['class' => 'cz-nav-back'])
                        ->url(fn (): string => route('home'))
                        ->sort(1),
                ]),
            ]))
            ->pages([
                MarketingDashboard::class,
                MarketingCompaniesPage::class,
                MarketingClientsPage::class,
                MarketingFormatsPage::class,
            ])
            ->userMenu(position: UserMenuPosition::Topbar)
            ->userMenuItems([
                'profile' => fn (Action $action): Action => $action
                    ->label('Mi perfil')
                    ->url(fn (): string => auth()->user()->profileUrl()),
                'logout' => fn (Action $action): Action => $action->label('Cerrar sesión'),
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_PROFILE_AFTER,
                fn (): View => view('filament.components.user-menu-theme'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('components.favicon-links'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('components.theme-bootstrap'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.components.skeleton-navigation'),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RememberWorkspace::class,
            ]);
    }
}
