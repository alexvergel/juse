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
    'requested_by',
    'approved_by',
    'consumed_by_valuation_id',
    'reason',
    'status',
    'responded_at',
])]
class ProductUnlockRequest extends Model
{
    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function companyClient(): BelongsTo
    {
        return $this->belongsTo(CompanyClient::class);
    }

    public function companyProduct(): BelongsTo
    {
        return $this->belongsTo(CompanyProduct::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function consumedByValuation(): BelongsTo
    {
        return $this->belongsTo(Valuation::class, 'consumed_by_valuation_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApprovedUnconsumed(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereNull('consumed_by_valuation_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->applyCommercialVisibility(
            $query,
            'product_unlock_requests.company_id',
            'product_unlock_requests.requested_by',
        );
    }

    public function approve(User $approver): void
    {
        $this->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'responded_at' => now(),
        ]);
    }

    public function reject(User $approver): void
    {
        $this->update([
            'status' => 'rejected',
            'approved_by' => $approver->id,
            'responded_at' => now(),
        ]);
    }
}
