<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\User;

class AuditLogFormatter
{
    private const SUBJECT_TYPE_LABELS = [
        Company::class => 'Empresa',
        CompanyClient::class => 'Cliente de empresa',
        CompanyMembership::class => 'Acceso a empresa',
        CompanyProduct::class => 'Producto de empresa',
        MasterClient::class => 'Cliente maestro',
        MasterProduct::class => 'Producto maestro',
        User::class => 'Usuario',
    ];

    public static function subjectTypeLabel(?string $subjectType): string
    {
        return self::SUBJECT_TYPE_LABELS[$subjectType] ?? 'Otro registro';
    }

    public static function eventFilterLabel(?string $event): string
    {
        return match ($event) {
            'created' => 'Creación',
            'deleted' => 'Eliminación',
            default => 'Actualización',
        };
    }

    public static function actionLabel(?string $event): string
    {
        return match ($event) {
            'created' => 'creó',
            'deleted' => 'eliminó',
            default => 'actualizó',
        };
    }

    public static function detail(?string $description, ?string $event): string
    {
        return $description === $event ? '-' : ($description ?? '-');
    }
}
