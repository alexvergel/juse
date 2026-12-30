<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'created_by',
    'legal_name',
    'tax_id',
    'logo_path',
    'dni',
    'fiscal_address',
    'email',
    'email_password',
    'phone',
    'status',
    'employee_count',
    'primary_activity',
    'secondary_activity',
    'reinfo',
    'tax_registry_status',
    'productive_site_address',
    'deposit_address',
    'invoice_documents',
    'grr',
    'transport_assumed_by',
    'requester_area',
    'contact_person',
    'contact_person_dni',
    'manager',
    'notes',
    'record_date',
])]
#[Hidden(['email_password'])]
class MasterClient extends Model
{
    use Concerns\OrdersRegistrations;
    use LogsActivity;

    public const STATUS_ACTIVE = 'ACTIVO';

    public const STATUS_REVIEW = 'REVISION';

    public const STATUS_INACTIVE = 'BAJA';

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_ACTIVE => 'Activo',
            self::STATUS_REVIEW => 'En revisión',
            self::STATUS_INACTIVE => 'De baja',
        ];
    }

    public static function statusLabel(?string $status): string
    {
        return self::statusOptions()[$status] ?? 'Sin estado';
    }

    protected function casts(): array
    {
        return [
            'employee_count' => 'integer',
            'email_password' => 'encrypted',
            'record_date' => 'date',
        ];
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_REVIEW => 'warning',
            default => 'gray',
        };
    }

    protected function clientCode(): Attribute
    {
        return Attribute::get(fn (): string => sprintf('CLI-%04d', (int) $this->getKey()));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept(['email_password']);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function companyClients(): HasMany
    {
        return $this->hasMany(CompanyClient::class);
    }

    public function marketingAssetLinks(): MorphOne
    {
        return $this->morphOne(MarketingAssetLink::class, 'linkable');
    }
}
