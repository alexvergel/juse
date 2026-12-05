<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use App\Policies\AreaPolicy;
use App\Policies\CompanyMembershipPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CompanyProductPolicy;
use App\Policies\MasterProductPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Area::class, AreaPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(CompanyMembership::class, CompanyMembershipPolicy::class);
        Gate::policy(CompanyProduct::class, CompanyProductPolicy::class);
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
