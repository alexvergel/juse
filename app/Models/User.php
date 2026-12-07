<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['email', 'password', 'username', 'first_names', 'paternal_surname', 'maternal_surname'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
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

        return $company->is_active
            && $this->companyMemberships()
                ->where('company_id', $company->getKey())
                ->where('is_active', true)
                ->exists();
    }

    public function hasCompanyPermission(Company $company, string $permission): bool
    {
        if (! $this->hasCompanyAccess($company)) {
            return false;
        }

        if ($this->hasRole('super_admin')) {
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

    public function hasAnyCompanyPermission(string $permission): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->companyMemberships()
            ->where('is_active', true)
            ->whereHas('company', fn ($query) => $query->where('is_active', true))
            ->whereHas('role.permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_approved) {
            return false;
        }

        return match ($panel->getId()) {
            'administracion' => $this->hasRole('super_admin')
                || $this->hasRole('catalog_manager'),
            'cotizacion' => $this->hasRole('super_admin')
                || $this->companyMemberships()
                    ->where('is_active', true)
                    ->whereHas('company', fn ($query) => $query->where('is_active', true))
                    ->whereHas(
                        'role.permissions',
                        fn ($query) => $query->whereIn('name', [
                            'clients.view',
                            'company_catalog.view',
                            'valuations.view',
                        ]),
                    )
                    ->exists(),
            default => false,
        };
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
