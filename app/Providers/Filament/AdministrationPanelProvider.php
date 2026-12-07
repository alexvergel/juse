<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\GlobalQuotationSettings;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyMemberships\CompanyMembershipResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdministrationPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('administracion')
            ->path('administracion')
            ->favicon(asset('images/orbit-mark.svg'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Instrument Sans')
            ->spa()
            ->spaUrlExceptions(fn (): array => [route('home')])
            ->topbar(false)
            ->themeSwitcher(false)
            ->collapsibleNavigationGroups(false)
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->login(Login::class)
            ->loginRouteSlug('iniciar-sesion')
            ->databaseNotifications()
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->brandName('ORBIT · Administración')
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->navigationGroups([
                'Configuración',
                'Organización',
                'Datos maestros',
                'Accesos',
                'ORBIT',
            ])
            ->resources([
                AreaResource::class,
                CompanyClientResource::class,
                CompanyMembershipResource::class,
                CompanyProductResource::class,
                CompanyResource::class,
                MasterProductResource::class,
                RoleResource::class,
                UserResource::class,
            ])
            ->pages([
                GlobalQuotationSettings::class,
            ])
            ->navigationItems([
                NavigationItem::make('Volver a ORBIT')
                    ->label('Volver a ORBIT')
                    ->icon(Heroicon::OutlinedHome)
                    ->group('ORBIT')
                    ->url(fn (): string => route('home'))
                    ->sort(1),
            ])
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('components.theme-bootstrap'),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('filament.auth.registration-link'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): View => view('filament.components.theme-toggle'),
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
            ]);
    }
}
