<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingLinkChange extends Model
{
    public const UPDATED_AT = null;

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function scopeForTarget(Builder $query, Company|MasterClient $record): Builder
    {
        return $query->where('linkable_type', $record->getMorphClass())
            ->where('linkable_id', $record->getKey());
    }
}
