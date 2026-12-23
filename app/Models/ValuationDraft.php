<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValuationDraft extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'company_id', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public static function ownedBy(User $user): Builder
    {
        return static::query()->where('user_id', $user->id)
            ->whereIn('company_id', $user->accessibleCompanies(['valuations.create'])->select('companies.id'));
    }
}
