<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int|null $area_id
 * @property list<string>|null $panel_ids
 * @property-read string $display_name
 */
class Role extends SpatieRole
{
    protected function casts(): array
    {
        return [
            'panel_ids' => 'array',
        ];
    }

    public function isSystemRole(): bool
    {
        return in_array($this->name, [
            'super_admin',
            'catalog_manager',
            'admin_empresa',
            'ventas',
            'compras',
            'logistica',
            'contador',
            'solo_lectura',
        ], true);
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn (?string $value): string => $value ?? match ($this->name) {
            'super_admin' => 'Administrador principal',
            'catalog_manager' => 'Administrador del catálogo',
            'admin_empresa' => 'Administrador de empresa',
            'ventas' => 'Ventas',
            'compras' => 'Compras',
            'logistica' => 'Logística',
            'contador' => 'Contabilidad',
            'solo_lectura' => 'Solo lectura',
            default => $this->name,
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function companyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function hasPanelAccess(string $panelId): bool
    {
        return in_array($panelId, $this->panel_ids ?? [], true);
    }
}
