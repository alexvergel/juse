<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\AdministrationDashboard;
use App\Filament\Pages\AuditLog;
use App\Filament\Pages\BackupManager;
use App\Filament\Pages\GlobalQuotationSettings;
use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyClients\Pages\AssignCompanyClients;
use App\Filament\Resources\CompanyMemberships\CompanyMembershipResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ManageEmployeeApprovals;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\OverviewStats;
use App\Filament\Widgets\RecentValuations;
use Filament\Enums\UserMenuPosition;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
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
            ->brandLogo(fn () => view('filament.administration-brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->brandName('ORBIT · Administración')
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->navigation(function (NavigationBuilder $navigation): NavigationBuilder {
                if (request()->segment(1) === 'cotizacion') {
                    return $navigation->groups(AdminPanelProvider::cotizacionNavigationGroups());
                }

                return $navigation->items([
                    NavigationItem::make('Dashboard')
                        ->key(AdministrationDashboard::class)
                        ->icon(Heroicon::OutlinedHome)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.pages.administration-dashboard'))
                        ->url(fn (): string => route('filament.administracion.pages.administration-dashboard'))
                        ->group(null)
                        ->sort(0)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && AdministrationDashboard::canAccess()),
                    NavigationItem::make('Empresas')
                        ->key(CompanyResource::class)
                        ->icon(CompanyResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.empresas.*'))
                        ->url(fn (): string => route('filament.administracion.resources.empresas.index'))
                        ->group(null)
                        ->sort(1)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && CompanyResource::canAccess()),
                    NavigationItem::make('Clientes')
                        ->key(MasterClientResource::class)
                        ->icon(MasterClientResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.clientes.*')
                            && ! request()->routeIs('filament.administracion.resources.clientes.assign'))
                        ->url(fn (): string => MasterClientResource::getUrl('index'))
                        ->group(null)
                        ->sort(2)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && MasterClientResource::canAccess()),
                    NavigationItem::make('Productos')
                        ->key(MasterProductResource::class)
                        ->icon(MasterProductResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.productos-maestros.*'))
                        ->url(fn (): string => route('filament.administracion.resources.productos-maestros.index'))
                        ->group(null)
                        ->sort(3)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && MasterProductResource::canAccess()),
                    NavigationItem::make('Asignación productos')
                        ->key(CompanyProductResource::class)
                        ->icon(CompanyProductResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.productos.*'))
                        ->url(fn (): string => route('filament.administracion.resources.productos.index'))
                        ->group(null)
                        ->sort(4)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && CompanyProductResource::canAccess()),
                    NavigationItem::make('Asignación empresas')
                        ->key(AreaCompanyAssignmentResource::class)
                        ->icon(AreaCompanyAssignmentResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.asignacion-empresas.*'))
                        ->url(fn (): string => route('filament.administracion.resources.asignacion-empresas.index'))
                        ->group(null)
                        ->sort(5)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && AreaCompanyAssignmentResource::canAccess()),
                    NavigationItem::make('Asignación clientes')
                        ->key(AssignCompanyClients::class)
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.clientes.assign'))
                        ->url(fn (): string => MasterClientResource::getUrl('assign'))
                        ->group(null)
                        ->sort(6)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && AssignCompanyClients::canAccess()),
                    NavigationItem::make('Accesos a empresas')
                        ->key(CompanyMembershipResource::class)
                        ->icon(CompanyMembershipResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.accesos-empresas.*'))
                        ->url(fn (): string => route('filament.administracion.resources.accesos-empresas.index'))
                        ->group(null)
                        ->sort(7)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && CompanyMembershipResource::canAccess()),
                    NavigationItem::make('Aprobaciones de empleados')
                        ->key(ManageEmployeeApprovals::class)
                        ->icon(Heroicon::OutlinedClock)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.empleados.aprobaciones'))
                        ->url(fn (): string => route('filament.administracion.resources.empleados.aprobaciones'))
                        ->group(null)
                        ->sort(8)
                        ->badge(fn (): ?string => EmployeeResource::getNavigationBadge(), color: EmployeeResource::getNavigationBadgeColor())
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && ManageEmployeeApprovals::canAccess()),
                    NavigationItem::make('Auditoría')
                        ->key(AuditLog::class)
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.pages.auditoria'))
                        ->url(fn (): string => route('filament.administracion.pages.auditoria'))
                        ->group(null)
                        ->sort(9)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && AuditLog::canAccess()),
                    NavigationItem::make('Empleados')
                        ->key(EmployeeResource::class)
                        ->icon(EmployeeResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.empleados.index')
                            || request()->routeIs('filament.administracion.resources.empleados.create')
                            || request()->routeIs('filament.administracion.resources.empleados.edit'))
                        ->url(fn (): string => route('filament.administracion.resources.empleados.index'))
                        ->group(null)
                        ->sort(10)
                        ->badge(fn (): ?string => EmployeeResource::getNavigationBadge(), color: EmployeeResource::getNavigationBadgeColor())
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && EmployeeResource::canAccess()),
                    NavigationItem::make('Áreas')
                        ->key(AreaResource::class)
                        ->icon(AreaResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.areas.*'))
                        ->url(fn (): string => route('filament.administracion.resources.areas.index'))
                        ->group(null)
                        ->sort(11)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && AreaResource::canAccess()),
                    NavigationItem::make('Roles')
                        ->key(RoleResource::class)
                        ->icon(RoleResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.roles.*'))
                        ->url(fn (): string => route('filament.administracion.resources.roles.index'))
                        ->group(null)
                        ->sort(12)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && RoleResource::canAccess()),
                    NavigationItem::make('Administradores')
                        ->key(UserResource::class)
                        ->icon(UserResource::getNavigationIcon())
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.resources.administradores.*'))
                        ->url(fn (): string => route('filament.administracion.resources.administradores.index'))
                        ->group(null)
                        ->sort(13)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && UserResource::canAccess()),
                    NavigationItem::make('Backups')
                        ->key(BackupManager::class)
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.pages.backups'))
                        ->url(fn (): string => route('filament.administracion.pages.backups'))
                        ->group(null)
                        ->sort(14)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && BackupManager::canAccess()),
                    NavigationItem::make('Configuración')
                        ->key(GlobalQuotationSettings::class)
                        ->icon(Heroicon::OutlinedCog6Tooth)
                        ->activeWhen(fn (): bool => request()->routeIs('filament.administracion.pages.configuracion'))
                        ->url(fn (): string => route('filament.administracion.pages.configuracion'))
                        ->group(null)
                        ->sort(15)
                        ->visible(fn (): bool => request()->segment(1) === 'administracion'
                            && GlobalQuotationSettings::canAccess()),
                ]);
            })
            ->resources([
                AreaResource::class,
                AreaCompanyAssignmentResource::class,
                CompanyClientResource::class,
                CompanyMembershipResource::class,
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
            ])
            ->widgets([
                OverviewStats::class,
                RecentValuations::class,
            ])
            ->userMenu(position: UserMenuPosition::Sidebar)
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
            ]);
    }
}
