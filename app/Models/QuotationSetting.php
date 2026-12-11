<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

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

    public static function current(): static
    {
        return static::query()->findOrFail(1);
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
