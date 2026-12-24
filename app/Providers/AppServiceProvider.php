<?php

namespace App\Providers;

use App\Filament\Pages\PageHeaderMetadata;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use App\Observers\AdminRecordObserver;
use App\Observers\CompanyObserver;
use App\Observers\RucLookupObserver;
use App\Policies\AreaPolicy;
use App\Policies\CompanyMembershipPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CompanyProductPolicy;
use App\Policies\MasterClientPolicy;
use App\Policies\MasterProductPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\AdminNotificationService;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AdminNotificationService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Company::observe(CompanyObserver::class);
        Company::observe(RucLookupObserver::class);
        MasterClient::observe(RucLookupObserver::class);
        Area::observe(AdminRecordObserver::class);
        Company::observe(AdminRecordObserver::class);
        CompanyClient::observe(AdminRecordObserver::class);
        CompanyMembership::observe(AdminRecordObserver::class);
        CompanyProduct::observe(AdminRecordObserver::class);
        MasterClient::observe(AdminRecordObserver::class);
        MasterProduct::observe(AdminRecordObserver::class);
        Role::observe(AdminRecordObserver::class);
        User::observe(AdminRecordObserver::class);

        FilamentView::registerRenderHook(
            PanelsRenderHook::SIDEBAR_FOOTER,
            static function (): View|string {
                return match (Filament::getCurrentPanel()?->getId()) {
                    'administracion' => view('filament.components.administration-sidebar-footer'),
                    'cotizacion' => view('filament.components.theme-toggle'),
                    default => '',
                };
            },
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE,
            static function (array $scopes): View|string {
                $metadata = PageHeaderMetadata::resolve($scopes);

                return $metadata === null
                    ? ''
                    : view('filament.components.page-heading-icon', ['icon' => $metadata['icon']]);
            },
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_HEADER_HEADING_AFTER,
            static function (array $scopes): View|string {
                $subheading = PageHeaderMetadata::resolve($scopes)['subheading'] ?? null;

                return $subheading === null
                    ? ''
                    : view('filament.components.page-heading-subheading', ['subheading' => $subheading]);
            },
        );

        Gate::policy(Area::class, AreaPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(CompanyMembership::class, CompanyMembershipPolicy::class);
        Gate::policy(CompanyProduct::class, CompanyProductPolicy::class);
        Gate::policy(MasterClient::class, MasterClientPolicy::class);
        Gate::policy(MasterProduct::class, MasterProductPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Table::configureUsing(static function (Table $table): void {
            $table
                ->lazyLoaded()
                ->loadingSkeleton();
        });
    }
}
