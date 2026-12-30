<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[Fillable([
    'company_code',
    'legal_name',
    'tax_id',
    'fiscal_address',
    'local_address',
    'email',
    'email_password',
    'phone',
    'sales_contact',
    'employee_count',
    'registry_status',
    'tax_condition',
    'sunat_ubigeo',
    'sunat_ubigeo_13',
    'is_good_taxpayer',
    'sales_contact_dni',
    'sales_contact_hired_at',
    'warehouse_contact',
    'warehouse_contact_dni',
    'warehouse_contact_hired_at',
    'warehouse_manager',
    'warehouse_manager_dni',
    'warehouse_manager_hired_at',
    'general_manager',
    'general_manager_title',
    'invoice_start_date',
    'business_activity',
    'provisional_branch',
    'ruc_establishments',
    'ruc_representatives',
    'activity_number',
    'primary_activity_number',
    'activity_detail',
    'observation',
    'logo_path',
    'primary_color',
    'secondary_color',
    'quotation_layout',
    'tax_rate',
    'product_block_days',
    'is_active',
])]
#[Hidden(['email_password'])]
class Company extends Model
{
    use Concerns\OrdersRegistrations;
    use LogsActivity;

    protected static function booted(): void
    {
        static::creating(function (Company $company): void {
            $company->fill(QuotationSetting::current()->companyAttributes());
        });
    }

    protected $attributes = [
        'tax_rate' => 18.00,
        'product_block_days' => 10,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'tax_rate' => 'decimal:2',
            'product_block_days' => 'integer',
            'is_active' => 'boolean',
            'employee_count' => 'integer',
            'ruc_establishments' => 'array',
            'ruc_representatives' => 'array',
            'email_password' => 'encrypted',
            'sales_contact_hired_at' => 'date',
            'warehouse_contact_hired_at' => 'date',
            'warehouse_manager_hired_at' => 'date',
            'invoice_start_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept(['email_password']);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class)->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['role_id', 'is_active'])
            ->withTimestamps();
    }

    public function catalogProducts(): HasMany
    {
        return $this->hasMany(CompanyProduct::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(CompanyClient::class);
    }

    public function valuations(): HasMany
    {
        return $this->hasMany(Valuation::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(MasterProduct::class, 'company_products')
            ->withPivot(['company_code', 'price', 'currency', 'is_active'])
            ->withTimestamps();
    }

    public function marketingAssetLinks(): MorphOne
    {
        return $this->morphOne(MarketingAssetLink::class, 'linkable');
    }
}
