<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable(['created_by', 'legal_name', 'tax_id', 'dni', 'fiscal_address', 'email', 'phone', 'status'])]
class MasterClient extends Model
{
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
            ->logOnlyDirty();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function companyClients(): HasMany
    {
        return $this->hasMany(CompanyClient::class);
    }
}
