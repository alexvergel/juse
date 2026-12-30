<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingLinkChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'type',
        'linkable_type',
        'linkable_id',
        'field',
        'previous_value',
        'new_value',
        'body',
        'parent_id',
        'resolved_at',
        'resolved_by',
        'user_id',
        'restored_from_id',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function isComment(): bool
    {
        return $this->type === 'comment';
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by')->withTrashed();
    }

    public function scopeForTarget(Builder $query, Company|MasterClient $record): Builder
    {
        return $query->where('linkable_type', $record->getMorphClass())
            ->where('linkable_id', $record->getKey());
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('type', 'comment')->oldest('id');
    }

    public function scopeThreads(Builder $query): Builder
    {
        return $query->where('type', 'comment')->whereNull('parent_id');
    }

    public function scopeOpenComments(Builder $query): Builder
    {
        return $query->threads()->whereNull('resolved_at');
    }
}
