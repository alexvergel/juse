<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\AdministrationDashboard;
use App\Filament\Pages\AuditLog;
use App\Filament\Pages\BackupManager;
use App\Filament\Pages\GlobalQuotationSettings;
use App\Filament\Pages\SystemReports;
use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyClients\Pages\AssignCompanyClients;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ManageEmployeeApprovals;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\OverviewStats;
use App\Filament\Widgets\RecentValuations;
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

class AdministrationPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('administracion')
            ->path('administracion')
            ->maxContentWidth(Width::Full)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            ->spa()
            ->spaUrlExceptions(fn (): array => [route('home')])
            ->topbar(false)
            ->themeSwitcher(false)
            ->collapsibleNavigationGroups(true)
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->login(Login::class)
            ->loginRouteSlug('iniciar-sesion')
            ->databaseNotifications()
            ->databaseNotificationsPollingInterval('10s')
            ->brandLogo(fn () => view('filament.administration-brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->brandName('JUNOVA · Administración')
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->navigation(function (NavigationBuilder $navigation): NavigationBuilder {
                if (request()->segment(1) === 'cotizacion') {
                    return $navigation->groups(AdminPanelProvider::cotizacionNavigationGroups());
                }

                return $navigation->groups([
                    NavigationGroup::make('General')->collapsible()->items([
                        NavigationItem::make('Resumen')
                            ->key(AdministrationDashboard::class)
                            ->icon(Heroicon::OutlinedRectangleGroup)
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.pages.administration-dashboard'))
                            ->url(fn (): string => route('filament.administracion.pages.administration-dashboard'))
                            ->sort(0)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && AdministrationDashboard::canAccess()),
                        NavigationItem::make('Reportes')
                            ->key(SystemReports::class)
                            ->icon(SystemReports::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.pages.reportes'))
                            ->url(fn (): string => SystemReports::getUrl())
                            ->sort(7)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && SystemReports::canAccess()),
                    ]),
                    NavigationGroup::make('Organización')->collapsible()->items([
                        NavigationItem::make('Empresas')
                            ->key(CompanyResource::class)
                            ->icon(CompanyResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.empresas.*'))
                            ->url(fn (): string => route('filament.administracion.resources.empresas.index'))
                            ->sort(1)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && CompanyResource::canAccess()),
                        NavigationItem::make('Áreas')
                            ->key(AreaResource::class)
                            ->icon(AreaResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.areas.*'))
                            ->url(fn (): string => route('filament.administracion.resources.areas.index'))
                            ->sort(11)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && AreaResource::canAccess()),
                        NavigationItem::make('Empleados')
                            ->key(EmployeeResource::class)
                            ->icon(EmployeeResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.empleados.index')
                                || request()->routeIs('filament.administracion.resources.empleados.create')
                                || request()->routeIs('filament.administracion.resources.empleados.edit')
                                || request()->routeIs('filament.administracion.resources.empleados.view'))
                            ->url(fn (): string => route('filament.administracion.resources.empleados.index'))
                            ->sort(8)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && EmployeeResource::canAccess()),
                    ]),
                    NavigationGroup::make('Catálogos')->collapsible()->items([
                        NavigationItem::make('Clientes')
                            ->key(MasterClientResource::class)
                            ->icon(MasterClientResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.clientes.*')
                                && ! request()->routeIs('filament.administracion.resources.clientes.assign'))
                            ->url(fn (): string => MasterClientResource::getUrl('index'))
                            ->sort(2)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && MasterClientResource::canAccess()),
                        NavigationItem::make('Productos')
                            ->key(MasterProductResource::class)
                            ->icon(MasterProductResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.productos-maestros.*'))
                            ->url(fn (): string => route('filament.administracion.resources.productos-maestros.index'))
                            ->sort(3)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && MasterProductResource::canAccess()),
                    ]),
                    NavigationGroup::make('Asignaciones')->collapsible()->items([
                        NavigationItem::make('Asignación empresas')
                            ->key(AreaCompanyAssignmentResource::class)
                            ->icon(AreaCompanyAssignmentResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.asignacion-empresas.*'))
                            ->url(fn (): string => route('filament.administracion.resources.asignacion-empresas.index'))
                            ->sort(5)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && AreaCompanyAssignmentResource::canAccess()),
                        NavigationItem::make('Asignación clientes')
                            ->key(AssignCompanyClients::class)
                            ->icon(Heroicon::OutlinedUserPlus)
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.clientes.assign'))
                            ->url(fn (): string => MasterClientResource::getUrl('assign'))
                            ->sort(6)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && AssignCompanyClients::canAccess()),
                        NavigationItem::make('Asignación productos')
                            ->key(CompanyProductResource::class)
                            ->icon(CompanyProductResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.productos.*'))
                            ->url(fn (): string => route('filament.administracion.resources.productos.index'))
                            ->sort(4)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && CompanyProductResource::canAccess()),
                    ]),
                    NavigationGroup::make('Accesos')->collapsible()->items([
                        NavigationItem::make('Aprobaciones')
                            ->icon(Heroicon::OutlinedClock)
                            ->url(fn () => route('filament.administracion.resources.empleados.aprobaciones'))
                            ->activeWhen(fn () => request()->routeIs('filament.administracion.resources.empleados.aprobaciones'))
                            ->badge(fn () => EmployeeResource::getNavigationBadge(), color: 'warning')
                            ->visible(fn () => ManageEmployeeApprovals::canAccess()),
                        NavigationItem::make('Roles')
                            ->key(RoleResource::class)
                            ->icon(RoleResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.roles.*'))
                            ->url(fn (): string => route('filament.administracion.resources.roles.index'))
                            ->sort(12)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && RoleResource::canAccess()),
                        NavigationItem::make('Administradores')
                            ->key(UserResource::class)
                            ->icon(UserResource::getNavigationIcon())
                            ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.administradores.*'))
                            ->url(fn (): string => route('filament.administracion.resources.administradores.index'))
                            ->sort(13)
                            ->visible(fn (): bool => request()->segment(1) === 'administracion'
                                && UserResource::canAccess()),
                    ]),
                    NavigationGroup::make('Sistema')->collapsible()->items([
                        NavigationItem::make('Auditoría')
                            ->icon(Heroicon::OutlinedClipboardDocumentList)
                            ->url(fn () => url('/administracion/auditoria'))
                            ->activeWhen(fn () => request()->is('administracion/auditoria'))
                            ->visible(fn () => BackupManager::canAccess()),
                        NavigationItem::make('Respaldos')
                            ->icon(Heroicon::OutlinedCircleStack)
                            ->url(fn () => url('/administracion/backups'))
                            ->activeWhen(fn () => request()->is('administracion/backups'))
                            ->visible(fn () => BackupManager::canAccess()),
                    ]),
                ]);
            })
            ->resources([
                AreaResource::class,
                AreaCompanyAssignmentResource::class,
                CompanyClientResource::class,
                CompanyProductResource::class,
                CompanyResource::class,
                EmployeeResource::class,
                MasterClientResource::class,
                MasterProductResource::class,
                RoleResource::class,
                UserResource::class,
            ])
            ->pages([
                AdministrationDashboard::class,
                AuditLog::class,
                BackupManager::class,
                GlobalQuotationSettings::class,
                SystemReports::class,
            ])
            ->widgets([
                OverviewStats::class,
                RecentValuations::class,
            ])
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->userMenuItems([
                Action::make('workspaces')
                    ->label('Cambiar de espacio')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->url(fn (): string => route('home')),
                'logout' => fn (Action $action): Action => $action->label('Cerrar sesión'),
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_PROFILE_AFTER,
                fn (): View => view('filament.components.administration-user-menu-theme'),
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
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.components.skeleton-navigation'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.components.administration-dashboard-charts'),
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
