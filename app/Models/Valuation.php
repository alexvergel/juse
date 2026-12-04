<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'company_id',
    'company_client_id',
    'created_by',
    'client_name',
    'client_tax_id',
    'client_fiscal_address',
    'client_delivery_address',
    'client_email',
    'client_phone',
    'exchange_rate',
    'tax_rate',
    'subtotal_pen',
    'tax_pen',
    'total_pen',
    'subtotal_usd',
    'tax_usd',
    'total_usd',
    'total_weight',
    'status',
    'valued_at',
])]
class Valuation extends Model
{
    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:6',
            'tax_rate' => 'decimal:2',
            'subtotal_pen' => 'decimal:4',
            'tax_pen' => 'decimal:4',
            'total_pen' => 'decimal:4',
            'subtotal_usd' => 'decimal:4',
            'tax_usd' => 'decimal:4',
            'total_usd' => 'decimal:4',
            'total_weight' => 'decimal:4',
            'valued_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(CompanyClient::class, 'company_client_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ValuationItem::class);
    }

    public function productUnlocks(): HasMany
    {
        return $this->hasMany(ProductUnlock::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('super_admin')) {
            return $query;
        }

        return $query->whereIn(
            'valuations.company_id',
            $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'valuations.view'))
                ->select('company_id'),
        );
    }
}
