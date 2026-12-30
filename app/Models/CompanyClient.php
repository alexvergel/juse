<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'company_id',
    'master_client_id',
    'delivery_address',
    'status',
    'productive_site_address',
    'deposit_address',
    'invoice_documents',
    'grr',
    'requester_area',
    'contact_person',
])]
class CompanyClient extends Model
{
    use Concerns\OrdersRegistrations;
    use LogsActivity;

    public const STATUS_ACTIVE = MasterClient::STATUS_ACTIVE;

    public const STATUS_REVIEW = MasterClient::STATUS_REVIEW;

    public const STATUS_INACTIVE = MasterClient::STATUS_INACTIVE;

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return MasterClient::statusOptions();
    }

    public static function statusLabel(?string $status): string
    {
        return MasterClient::statusLabel($status);
    }

    public static function statusColor(?string $status): string
    {
        return MasterClient::statusColor($status);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function masterClient(): BelongsTo
    {
        return $this->belongsTo(MasterClient::class);
    }

    public function valuations(): HasMany
    {
        return $this->hasMany(Valuation::class);
    }
}
