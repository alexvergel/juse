<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['email', 'password', 'username', 'first_names', 'paternal_surname', 'maternal_surname'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    public const ADMINISTRATOR_ROLES = ['super_admin', 'catalog_manager'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, SoftDeletes;

    protected $attributes = [
        'is_approved' => true,
    ];

    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => Str::squish(
            "{$this->first_names} {$this->paternal_surname}",
        ));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'email',
                'username',
                'first_names',
                'paternal_surname',
                'maternal_surname',
                'is_approved',
            ])
            ->logOnlyDirty();
    }

    public function companyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function valuationsCreated(): HasMany
    {
        return $this->hasMany(Valuation::class, 'created_by');
    }

    public function productUnlocks(): HasMany
    {
        return $this->hasMany(ProductUnlock::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)
            ->withPivot(['role_id', 'is_active'])
            ->withTimestamps();
    }

    public function hasCompanyAccess(Company $company): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $company->is_active && (
            $this->hasAssignedPermission('companies.view')
            || $this->companyMemberships()
                ->where('company_id', $company->getKey())
                ->where('is_active', true)
                ->exists()
        );
    }

    public function hasCompanyPermission(Company $company, string $permission): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        if (! $company->is_active) {
            return false;
        }

        if ($this->hasAssignedAreaCompanyPermission($company, [$permission])) {
            return true;
        }

        return $this->companyMemberships()
            ->where('company_id', $company->getKey())
            ->where('is_active', true)
            ->whereHas('role.permissions', function ($query) use ($permission): void {
                $query->where('name', $permission);
            })
            ->exists();
    }

    /**
     * @param  string|list<string>  $permissions
     */
    public function hasAnyCompanyPermission(string|array $permissions): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        $permissions = (array) $permissions;

        if ($this->assignedAreaCompanies($permissions)->exists()) {
            return true;
        }

        return $this->companyMemberships()
            ->where('is_active', true)
            ->whereHas('company', fn ($query) => $query->where('is_active', true))
            ->whereHas('role.permissions', fn ($query) => $query->whereIn('name', $permissions))
            ->exists();
    }

    /**
     * @param  list<string>  $permissions
     * @return Builder<Company>
     */
    public function accessibleCompanies(array $permissions): Builder
    {
        $companies = Company::query()->where('is_active', true);

        if ($this->hasRole('super_admin')) {
            return $companies;
        }

        $roleAreaIds = $this->assignedRoleAreaIds($permissions);

        return $companies->where(function (Builder $query) use ($permissions, $roleAreaIds): void {
            $query
                ->whereHas('areas', fn (Builder $areaQuery) => $areaQuery->whereIn('areas.id', $roleAreaIds))
                ->orWhereIn(
                    'companies.id',
                    $this->companyMemberships()
                        ->where('is_active', true)
                        ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                        ->whereHas(
                            'role.permissions',
                            fn (Builder $permissionQuery) => $permissionQuery->whereIn('name', $permissions),
                        )
                        ->select('company_id'),
                );
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_approved) {
            return false;
        }

        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->panelAccessRoles()
            ->contains(fn (Role $role): bool => $role->hasPanelAccess($panel->getId()));
    }

    private function hasAssignedPermission(string $permission): bool
    {
        return $this->getAllPermissions()->contains('name', $permission);
    }

    /**
     * @param  list<string>  $permissions
     * @return Builder<Company>
     */
    private function assignedAreaCompanies(array $permissions): Builder
    {
        $roleAreaIds = $this->assignedRoleAreaIds($permissions);

        return Company::query()
            ->where('is_active', true)
            ->whereHas('areas', fn (Builder $query) => $query->whereIn('areas.id', $roleAreaIds));
    }

    /**
     * @param  list<string>  $permissions
     */
    private function hasAssignedAreaCompanyPermission(Company $company, array $permissions): bool
    {
        $roleAreaIds = $this->assignedRoleAreaIds($permissions);

        return $company->areas()
            ->whereIn('areas.id', $roleAreaIds)
            ->exists();
    }

    /**
     * @param  list<string>  $permissions
     * @return Builder<Role>
     */
    private function assignedRoleAreaIds(array $permissions): Builder
    {
        return $this->roles()
            ->where('roles.guard_name', 'web')
            ->whereNotNull('roles.area_id')
            ->whereHas(
                'permissions',
                fn (Builder $query) => $query->whereIn('name', $permissions),
            )
            ->select('roles.area_id')
            ->getQuery();
    }

    /**
     * @return Collection<int, Role>
     */
    private function panelAccessRoles(): Collection
    {
        $roles = $this->roles()
            ->where('guard_name', 'web')
            ->get();

        $membershipRoles = $this->companyMemberships()
            ->where('is_active', true)
            ->whereHas('company', fn (Builder $query) => $query->where('is_active', true))
            ->with('role')
            ->get()
            ->pluck('role')
            ->filter(fn (mixed $role): bool => $role instanceof Role && $role->guard_name === 'web');

        return $roles->merge($membershipRoles)->unique('id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_approved' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
