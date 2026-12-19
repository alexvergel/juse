<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'type',
    'code',
    'rubro',
    'family',
    'subfamily',
    'product_category',
    'price_pen',
    'unit_of_measure',
    'description',
    'image_path',
    'unit_weight',
    'is_active',
])]
class MasterProduct extends Model
{
    public const array RUBROS = [
        'ferreteria' => 'Ferretería',
        'tecnologia_ti' => 'Tecnología TIC',
        'abarrotes' => 'Abarrotes',
        'repuestos_automotrices' => 'Repuestos de carros',
        'libreria' => 'Librería',
        'construccion' => 'Construcción',
        'mineria' => 'Minería',
        'otros' => 'Otros',
    ];

    public const string DEFAULT_RUBRO = 'ferreteria';

    use LogsActivity;

    protected $attributes = [
        'is_active' => true,
        'rubro' => self::DEFAULT_RUBRO,
    ];

    protected function casts(): array
    {
        return [
            'price_pen' => 'decimal:4',
            'unit_weight' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty();
    }

    public function companyCatalogEntries(): HasMany
    {
        return $this->hasMany(CompanyProduct::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_products')
            ->withPivot(['company_code', 'price', 'currency', 'is_active'])
            ->withTimestamps();
    }

    public function spareParts(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'master_product_spare_parts',
            'master_product_id',
            'spare_part_id',
        );
    }

    public function usedInMasterProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'master_product_spare_parts',
            'spare_part_id',
            'master_product_id',
        );
    }
}
