<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
    'series_id',
    'version',
    'status',
    'expires_on',
])]
class Quotation extends Model
{
    protected function casts(): array
    {
        return [
            'validity_days' => 'integer',
            'payment_due_days' => 'integer',
            'issued_at' => 'datetime',
            'expires_on' => 'date',
        ];
    }

    public const STATES = [
        'draft' => 'Borrador',
        'issued' => 'Emitida',
        'sent' => 'Enviada',
        'negotiating' => 'En negociación',
        'approved' => 'Aprobada',
        'rejected' => 'Rechazada',
        'expired' => 'Vencida',
        'replaced' => 'Reemplazada',
    ];

    public const OPEN = ['draft', 'issued', 'sent', 'negotiating'];

    public function events(): HasMany
    {
        return $this->hasMany(QuotationEvent::class)->latest('id');
    }

    public function commercialStatus(): string
    {
        return in_array($this->status, self::OPEN, true) && $this->expires_on?->isBefore(today())
            ? 'expired' : $this->status;
    }

    public function scopeWithStatus(Builder $query, string $value): Builder
    {
        if ($value === 'expired') {
            return $query->whereIn('status', self::OPEN)->where('expires_on', '<', today()->toDateString());
        }

        return $query->where('status', $value)
            ->when(in_array($value, self::OPEN, true), fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', today()->toDateString())));
    }

    public function transitions(): array
    {
        $keys = match ($this->commercialStatus()) {
            'draft', 'issued' => ['sent', 'approved', 'rejected'],
            'sent' => ['negotiating', 'approved', 'rejected'],
            'negotiating' => ['approved', 'rejected'],
            default => [],
        };

        return array_intersect_key(self::STATES, array_flip($keys));
    }

    public function series(): Builder
    {
        $root = $this->series_id ?? $this->id;

        return self::query()->where('company_id', $this->company_id)
            ->where(fn (Builder $query) => $query->whereKey($root)->orWhere('series_id', $root))
            ->orderByDesc('version');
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
            $user->accessibleCompanies(['valuations.view'])->select('companies.id'),
        );
    }
}
