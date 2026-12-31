<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\CommercialReports;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\CompanyClients\CompanyClientReadOnlyResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('cotizacion')
            ->path('cotizacion')
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/quotation/theme.css')
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            ->spa()
            ->spaUrlExceptions(fn (): array => [route('home')])
            ->topbar()
            ->topNavigation()
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->themeSwitcher(false)
            ->collapsibleNavigationGroups(false)
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->login(Login::class)
            ->loginRouteSlug('iniciar-sesion')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->brandName('JUNOVA · Cotización')
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->navigation(fn (NavigationBuilder $navigation): NavigationBuilder => $navigation->groups(self::cotizacionNavigationGroups()))
            ->resources([
                CompanyClientReadOnlyResource::class,
                CompanyProductResource::class,
                ValuationResource::class,
                QuotationResource::class,
            ])
            ->pages([
                Dashboard::class,
                CommercialReports::class,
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
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('filament.auth.registration-link'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): View => view('filament.components.topbar-controls'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): View => view('filament.components.sidebar-new-valuation'),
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

    /**
     * @return array<NavigationGroup>
     */
    public static function cotizacionNavigationGroups(): array
    {
        return [
            NavigationGroup::make()->items([
                NavigationItem::make(ValuationResource::getNavigationLabel())
                    ->key(ValuationResource::class)
                    ->icon(ValuationResource::getNavigationIcon())
                    ->activeWhen(fn (): bool => request()->routeIs('filament.cotizacion.resources.valorizaciones.*'))
                    ->url(fn (): string => route('filament.cotizacion.resources.valorizaciones.index'))
                    ->sort(1)
                    ->visible(fn (): bool => ValuationResource::canAccess()),
                NavigationItem::make(QuotationResource::getNavigationLabel())
                    ->key(QuotationResource::class)
                    ->icon(QuotationResource::getNavigationIcon())
                    ->activeWhen(fn (): bool => request()->routeIs('filament.cotizacion.resources.cotizaciones.*'))
                    ->url(fn (): string => route('filament.cotizacion.resources.cotizaciones.index'))
                    ->sort(2)
                    ->visible(fn (): bool => QuotationResource::canAccess()),
                NavigationItem::make('Resumen')
                    ->key(Dashboard::class)
                    ->icon(Heroicon::OutlinedHomeModern)
                    ->activeWhen(fn (): bool => request()->routeIs('filament.cotizacion.pages.resumen'))
                    ->url(fn (): string => Dashboard::getUrl())
                    ->sort(3),
            ]),
            NavigationGroup::make()->items([
                NavigationItem::make(CompanyClientReadOnlyResource::getNavigationLabel())
                    ->key(CompanyClientReadOnlyResource::class)
                    ->icon(CompanyClientReadOnlyResource::getNavigationIcon())
                    ->activeWhen(fn (): bool => request()->routeIs('filament.cotizacion.resources.clientes.*'))
                    ->url(fn (): string => route('filament.cotizacion.resources.clientes.index'))
                    ->extraAttributes(['class' => 'cz-nav-sep'])
                    ->sort(1)
                    ->visible(fn (): bool => CompanyClientReadOnlyResource::canAccess()),
                NavigationItem::make(CompanyProductResource::getNavigationLabel())
                    ->key(CompanyProductResource::class)
                    ->icon(CompanyProductResource::getNavigationIcon())
                    ->activeWhen(fn (): bool => request()->routeIs('filament.cotizacion.resources.productos.*'))
                    ->url(fn (): string => route('filament.cotizacion.resources.productos.index'))
                    ->sort(2)
                    ->visible(fn (): bool => CompanyProductResource::canAccess()),
                NavigationItem::make(CommercialReports::getNavigationLabel())
                    ->key(CommercialReports::class)
                    ->icon(CommercialReports::getNavigationIcon())
                    ->activeWhen(fn (): bool => request()->routeIs('filament.cotizacion.pages.reportes'))
                    ->url(fn (): string => route('filament.cotizacion.pages.reportes'))
                    ->sort(3)
                    ->visible(fn (): bool => CommercialReports::canAccess()),
            ]),
            NavigationGroup::make()->items([
                NavigationItem::make('Volver a JUNOVA')
                    ->label('Volver a JUNOVA')
                    ->icon(Heroicon::OutlinedHome)
                    ->extraAttributes(['class' => 'cz-nav-back'])
                    ->url(fn (): string => route('home'))
                    ->sort(1),
            ]),
        ];
    }
}
