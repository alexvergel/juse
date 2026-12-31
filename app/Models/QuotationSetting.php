<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'quotation_layout',
    'exchange_rate',
    'tax_rate',
    'product_block_days',
])]
class QuotationSetting extends Model
{
    protected $attributes = [
        'id' => 1,
        'tax_rate' => 18.00,
        'product_block_days' => 10,
    ];

    public const CURRENT_CACHE_KEY = 'quotation_setting:current';

    protected static function booted(): void
    {
        $flushCache = static function (): void {
            Cache::forget(self::CURRENT_CACHE_KEY);
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }

    public static function current(): static
    {
        $attributes = Cache::get(self::CURRENT_CACHE_KEY);

        // Las versiones anteriores guardaban el modelo completo en caché.
        if (! is_array($attributes) || (int) ($attributes['id'] ?? 0) !== 1) {
            $settings = static::query()->findOrFail(1);
            Cache::forever(self::CURRENT_CACHE_KEY, $settings->getRawOriginal());

            return $settings;
        }

        return (new static)->newFromBuilder($attributes);
    }

    /**
     * @return array{quotation_layout: ?string, tax_rate: string, product_block_days: int}
     */
    public function companyAttributes(): array
    {
        return [
            'quotation_layout' => $this->quotation_layout,
            'tax_rate' => $this->tax_rate,
            'product_block_days' => $this->product_block_days,
        ];
    }

    public function syncCompanies(): void
    {
        Company::query()->update($this->companyAttributes());
    }

    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:6',
            'tax_rate' => 'decimal:2',
            'product_block_days' => 'integer',
        ];
    }
}
