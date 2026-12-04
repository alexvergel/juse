<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'valuation_id',
    'company_id',
    'company_product_id',
    'master_product_id',
    'product_code',
    'product_description',
    'unit_of_measure',
    'quantity',
    'unit_weight',
    'source_price',
    'source_currency',
    'unit_price_pen',
    'unit_net_pen',
    'line_subtotal_pen',
    'line_tax_pen',
    'line_total_pen',
    'unit_price_usd',
    'unit_net_usd',
    'line_subtotal_usd',
    'line_tax_usd',
    'line_total_usd',
    'total_weight',
])]
class ValuationItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_weight' => 'decimal:4',
            'source_price' => 'decimal:4',
            'unit_price_pen' => 'decimal:4',
            'unit_net_pen' => 'decimal:4',
            'line_subtotal_pen' => 'decimal:4',
            'line_tax_pen' => 'decimal:4',
            'line_total_pen' => 'decimal:4',
            'unit_price_usd' => 'decimal:4',
            'unit_net_usd' => 'decimal:4',
            'line_subtotal_usd' => 'decimal:4',
            'line_tax_usd' => 'decimal:4',
            'line_total_usd' => 'decimal:4',
            'total_weight' => 'decimal:4',
        ];
    }

    public function valuation(): BelongsTo
    {
        return $this->belongsTo(Valuation::class);
    }

    public function companyProduct(): BelongsTo
    {
        return $this->belongsTo(CompanyProduct::class);
    }

    public function masterProduct(): BelongsTo
    {
        return $this->belongsTo(MasterProduct::class);
    }
}
