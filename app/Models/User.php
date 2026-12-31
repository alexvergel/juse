<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['email', 'password', 'username', 'first_names', 'paternal_surname', 'maternal_surname', 'nickname', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasName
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

    public function profileUrl(): string
    {
        return filled($this->username)
            ? route('profile.employee', ['username' => $this->username])
            : route('profile.show');
    }

    public function getFilamentName(): string
    {
        if (filled($this->nickname)) {
            return $this->nickname;
        }

        return filled($this->name) ? $this->name : (string) $this->username;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        $avatarPath = $this->avatar_path;

        if (blank($avatarPath)) {
            return null;
        }

        return $this->getAvatarOption() !== null
            ? asset($avatarPath)
            : Storage::disk('public')->url($avatarPath);
    }

    /**
     * @return array{slug: string, label: string, palette: list<string>, palette_id?: string}|null
     */
    public function getAvatarOption(): ?array
    {
        $avatarPath = $this->avatar_path;

        if (! is_string($avatarPath)) {
            return null;
        }

        if (preg_match('/\Aimages\/avatars\/aesthetic\/([a-z0-9-]+)\/([a-z0-9-]+)\.svg\z/', $avatarPath, $matches) === 1) {
            $avatar = config("employee_avatar_catalog.avatars.{$matches[1]}");
            $paletteId = $matches[2];
            $palette = config("employee_avatar_catalog.palettes.{$paletteId}");

            if (! is_array($avatar) || ! is_array($palette)) {
                return null;
            }

            $colors = [];

            foreach (['primary', 'light', 'shadow', 'accent', 'bg', 'top', 'bottom'] as $colorKey) {
                if (! is_string($palette[$colorKey] ?? null)) {
                    return null;
                }

                $colors[] = $palette[$colorKey];
            }

            if (! is_string($avatar['name'] ?? null)) {
                return null;
            }

            return [
                'slug' => $matches[1],
                'label' => $avatar['name'],
                'palette' => $colors,
                'palette_id' => $paletteId,
            ];
        }

        foreach (config('employee_avatars', []) as $slug => $avatar) {
            if (
                is_string($slug)
                && is_array($avatar)
                && $avatarPath === "images/avatars/{$slug}.svg"
            ) {
                return [
                    'slug' => $slug,
                    'label' => $avatar['label'],
                    'palette' => $avatar['palette'],
                ];
            }
        }

        return null;
    }

    public function getAvatarPaletteColor(): ?string
    {
        $color = $this->getAvatarOption()['palette'][0] ?? null;

        return is_string($color) ? $color : null;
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

        return $company->is_active
            && $this->accessibleCompanies(['companies.view'])
                ->whereKey($company->getKey())
                ->exists();
    }

    public function hasCompanyPermission(Company $company, string $permission): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        if (! $company->is_active) {
            return false;
        }

        return $this->hasAssignedAreaCompanyPermission($company, [$permission]);
    }

    /**
     * @return list<int>
     */
    public function supervisedCommercialAreaIds(?Company $company = null): array
    {
        $query = $this->roles()
            ->where('roles.guard_name', 'web')
            ->whereNotNull('roles.area_id')
            ->whereHas(
                'permissions',
                fn (Builder $permissionQuery) => $permissionQuery->whereIn('name', [
                    'valuations.view_team',
                    'valuations.unlock_approve',
                    'valuations.unlock',
                ]),
            );

        if ($company instanceof Company) {
            $query->whereHas(
                'area.companies',
                fn (Builder $companyQuery) => $companyQuery->whereKey($company->getKey())->where('companies.is_active', true),
            );
        }

        return $query->pluck('roles.area_id')
            ->filter(fn ($id): bool => is_numeric($id))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function canViewCommercialRecordFor(Company $company, int $ownerUserId): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        if (! $this->hasCompanyPermission($company, 'valuations.view')) {
            return false;
        }

        if ($ownerUserId === $this->getKey()) {
            return true;
        }

        $supervisedAreaIds = $this->supervisedCommercialAreaIds($company);

        if ($supervisedAreaIds === []) {
            return false;
        }

        return self::query()
            ->whereKey($ownerUserId)
            ->whereHas('roles', fn (Builder $roleQuery) => $roleQuery
                ->where('roles.guard_name', 'web')
                ->whereIn('roles.area_id', $supervisedAreaIds))
            ->exists();
    }

    public function applyCommercialVisibility(Builder $query, string $companyColumn, string $ownerColumn): Builder
    {
        if ($this->hasRole('super_admin')) {
            return $query;
        }

        $query->whereIn(
            $companyColumn,
            $this->accessibleCompanies(['valuations.view'])->select('companies.id'),
        );

        $supervisedAreaIds = $this->supervisedCommercialAreaIds();

        return $query->where(function (Builder $visibilityQuery) use ($companyColumn, $ownerColumn, $supervisedAreaIds): void {
            $visibilityQuery->where($ownerColumn, $this->getKey());

            if ($supervisedAreaIds !== []) {
                $visibilityQuery->orWhere(function (Builder $teamQuery) use ($companyColumn, $ownerColumn, $supervisedAreaIds): void {
                    $teamQuery
                        ->whereIn(
                            $companyColumn,
                            Company::query()
                                ->where('is_active', true)
                                ->whereHas('areas', fn (Builder $areaQuery) => $areaQuery->whereIn('areas.id', $supervisedAreaIds))
                                ->select('companies.id'),
                        )
                        ->whereIn(
                            $ownerColumn,
                            self::query()
                                ->whereHas('roles', fn (Builder $roleQuery) => $roleQuery
                                    ->where('roles.guard_name', 'web')
                                    ->whereIn('roles.area_id', $supervisedAreaIds))
                                ->select('users.id'),
                        );
                });
            }
        });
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

        return $this->assignedAreaCompanies($permissions)->exists();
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

        return $companies->whereHas(
            'areas',
            fn (Builder $query) => $query->whereIn('areas.id', $roleAreaIds),
        );
    }

    public function canOperateWorkspace(string $panel, int $company, string $permission): bool
    {
        if (! $this->is_approved || $this->suspended_at) {
            return false;
        }

        return $this->hasRole('super_admin') || $this->roles()->where('guard_name', 'web')
            ->whereHas('area.companies', fn ($q) => $q->whereKey($company)->where('companies.is_active', true))
            ->whereHas('permissions', fn ($q) => $q->where('name', $permission))
            ->get()->contains(fn ($role) => $role->hasPanelAccess($panel));
    }

    public function workspaceCompanies(string $panel, array $permissions = []): Builder
    {
        $companies = Company::query()->where('is_active', true);
        if (! $this->is_approved || $this->suspended_at) {
            return $companies->whereRaw('1 = 0');
        }
        if ($this->hasRole('super_admin')) {
            return $companies;
        }
        $areas = $this->panelAccessRoles()->filter(fn (Role $role) => $role->hasPanelAccess($panel))
            ->when($permissions !== [], fn ($roles) => $roles->load('permissions')
                ->filter(fn (Role $role) => ! array_diff($permissions, $role->permissions->pluck('name')->all())))
            ->pluck('area_id')->filter();

        return $companies->whereHas('areas', fn (Builder $q) => $q->whereIn('areas.id', $areas));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_approved || $this->suspended_at) {
            return false;
        }

        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->panelAccessRoles()
            ->contains(fn (Role $role): bool => $role->hasPanelAccess($panel->getId()));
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

        return $roles;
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
            'last_login_at' => 'datetime',
            'suspended_at' => 'datetime',
            'is_approved' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
