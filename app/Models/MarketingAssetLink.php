<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'linkable_type',
    'linkable_id',
    'logo_url',
    'letterhead_url',
    'seals_url',
    'format_quotation_url',
    'format_requisition_url',
    'format_purchase_order_url',
    'format_warehouse_exit_url',
    'format_warehouse_entry_url',
    'brochure_url',
    'business_card_url',
    'flyer_url',
    'cover_letter_url',
    'bank_card_url',
    'binder_spine_url',
    'website_url',
    'fanpage_url',
    'promo_video_url',
    'notes',
    'updated_by',
])]
class MarketingAssetLink extends Model
{
    protected function casts(): array
    {
        return ['changed_fields' => 'array'];
    }

    public const COMPANY_FIELDS = [
        'logo_url' => 'Logo',
        'letterhead_url' => 'Hoja membretada',
        'seals_url' => 'Sellos',
        'business_card_url' => 'Tarjeta de presentación',
        'format_quotation_url' => 'Cotización',
        'format_requisition_url' => 'Requerimiento y Orden de Compra',
        'format_purchase_order_url' => 'Orden de compra',
        'format_warehouse_exit_url' => 'Salida e Ingreso de almacén',
        'format_warehouse_entry_url' => 'Ingreso de almacén',
        'cover_letter_url' => 'Carta de presentación',
        'brochure_url' => 'Brochure',
        'flyer_url' => 'Volante',
        'promo_video_url' => 'Video publicitario',
        'website_url' => 'Página web',
        'fanpage_url' => 'Fanpage (Página de Facebook)',
        'bank_card_url' => 'Tarjeta cuenta bancaria',
        'binder_spine_url' => 'Lomo para archivador',
    ];

    public const CLIENT_FIELDS = [
        'logo_url' => 'Logo',
        'letterhead_url' => 'Hoja membretada',
        'seals_url' => 'Sellos',
        'format_quotation_url' => 'Cotización',
        'brochure_url' => 'Brochure / Otros',
        'fanpage_url' => 'Fanpage (Página de Facebook)',
    ];

    public function scopeWithResources(Builder $query, array $fields): Builder
    {
        return $query->where(function (Builder $links) use ($fields): void {
            foreach (array_keys($fields) as $field) {
                $links->orWhereRaw("TRIM({$field}) <> ''");
            }
        });
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, array{label: string, url: string}>
     */
    public function filledLinks(array $fields): array
    {
        $links = [];

        foreach ($fields as $attribute => $label) {
            $url = trim((string) $this->{$attribute});

            if ($url !== '') {
                $links[$attribute] = [
                    'label' => $label,
                    'url' => $url,
                ];
            }
        }

        return $links;
    }
}
