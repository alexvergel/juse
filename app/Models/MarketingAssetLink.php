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
    'quotation_format_url',
    'quotation_list_url',
    'banner_url',
    'brochure_url',
    'business_card_url',
    'flyer_url',
    'cover_letter_url',
    'bank_card_url',
    'binder_spine_url',
    'website_url',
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
        'quotation_format_url' => 'Formato de cotización',
        'quotation_list_url' => 'Lista de cotización',
        'banner_url' => 'Banner',
        'brochure_url' => 'Brochure',
        'business_card_url' => 'Tarjeta de presentación',
        'flyer_url' => 'Volante',
        'cover_letter_url' => 'Carta de presentación',
        'bank_card_url' => 'Tarjeta cuenta bancaria',
        'binder_spine_url' => 'Lomo para archivador',
        'website_url' => 'Página web',
        'promo_video_url' => 'Video publicitario',
    ];

    public const CLIENT_FIELDS = [
        'logo_url' => 'Logo',
        'letterhead_url' => 'Hoja membretada',
        'quotation_format_url' => 'Formato de cotización',
        'quotation_list_url' => 'Lista de cotización',
        'banner_url' => 'Banner',
        'brochure_url' => 'Brochure / Otros',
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
