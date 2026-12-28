<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'company_client_id',
    'company_product_id',
    'previous_valuation_id',
    'valuation_id',
    'user_id',
    'reason',
    'unlocked_at',
])]
class ProductUnlock extends Model
{
    protected function casts(): array
    {
        return [
            'unlocked_at' => 'datetime',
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

    public function previousValuation(): BelongsTo
    {
        return $this->belongsTo(Valuation::class, 'previous_valuation_id');
    }

    public function companyClient(): BelongsTo
    {
        return $this->belongsTo(CompanyClient::class);
    }

    public function companyProduct(): BelongsTo
    {
        return $this->belongsTo(CompanyProduct::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->applyCommercialVisibility($query, 'product_unlocks.company_id', 'product_unlocks.user_id');
    }
}
