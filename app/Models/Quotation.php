<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'valuation_id',
    'created_by',
    'quotation_number',
    'currency',
    'payment_method',
    'validity_days',
    'payment_due_days',
    'delivery_term',
    'delivery_address',
    'request_number',
    'delivery_responsible',
    'issuer_name',
    'issuer_tax_id',
    'issuer_fiscal_address',
    'issuer_email',
    'issuer_phone',
    'issuer_logo_path',
    'issuer_primary_color',
    'issuer_secondary_color',
    'issuer_layout',
    'issued_at',
])]
class Quotation extends Model
{
    protected function casts(): array
    {
        return [
            'validity_days' => 'integer',
            'payment_due_days' => 'integer',
            'issued_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function valuation(): BelongsTo
    {
        return $this->belongsTo(Valuation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('super_admin')) {
            return $query;
        }

        return $query->whereIn(
            'quotations.company_id',
            $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'valuations.view'))
                ->select('company_id'),
        );
    }
}
