<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Marketing\Pages\MarketingDashboard;
use App\Http\Middleware\RememberWorkspace;
use Filament\Actions\Action;
use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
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
            ->pages([
                MarketingDashboard::class,
            ])
            ->navigationItems([
                NavigationItem::make('Volver a JUNOVA')
                    ->label('Volver a JUNOVA')
                    ->icon(Heroicon::OutlinedHome)
                    ->extraAttributes(['class' => 'cz-nav-back'])
                    ->url(fn (): string => route('home'))
                    ->sort(1),
            ])
            ->userMenu(position: UserMenuPosition::Topbar)
            ->userMenuItems([
                'profile' => fn (Action $action): Action => $action
                    ->label('Mi perfil')
                    ->url(fn (): string => route('profile.show')),
                Action::make('workspaces')
                    ->label('Cambiar de espacio')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->url(fn (): string => route('home')),
                'logout' => fn (Action $action): Action => $action->label('Cerrar sesión'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('components.favicon-links'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('components.theme-bootstrap'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('filament.components.topbar-bootstrap'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): View => view('filament.components.topbar-location'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): View => view('filament.components.topbar-controls'),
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
