<?php

namespace App\Services;

class PermissionCatalog
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function definitions(): array
    {
        $workspace = [];
        foreach (\App\Models\WorkspaceRecord::MARKETING + \App\Models\WorkspaceRecord::SYSTEMS as $kind => $title) {
            foreach (['create' => 'Crear', 'update' => 'Editar'] as $operation => $label) {
                $workspace["$kind.$operation"] = ['label' => $label.' '.mb_strtolower($title), 'description' => 'En las empresas del área con acceso al panel.'];
            }
        }

        return [
            ...$workspace,
            'companies.view' => [
                'label' => 'Ver empresas',
                'description' => 'Consultar indicadores e información de las empresas asignadas.',
            ],
            'companies.create' => [
                'label' => 'Crear empresas',
                'description' => 'Crear empresas desde el panel de administración general.',
            ],
            'companies.update' => [
                'label' => 'Editar empresas',
                'description' => 'Editar la información de las empresas a las que se tiene acceso.',
            ],
            'companies.users.manage' => [
                'label' => 'Gestionar accesos a empresas',
                'description' => 'Administrar usuarios, roles y accesos dentro de las empresas permitidas.',
            ],
            'catalog.view' => [
                'label' => 'Consultar catálogo maestro',
                'description' => 'Ver productos y repuestos del catálogo maestro.',
            ],
            'catalog.manage' => [
                'label' => 'Gestionar catálogo maestro',
                'description' => 'Crear y editar productos y repuestos del catálogo maestro.',
            ],
            'company_catalog.view' => [
                'label' => 'Ver productos asignados',
                'description' => 'Consultar productos y precios asignados a las empresas permitidas.',
            ],
            'company_catalog.manage' => [
                'label' => 'Gestionar productos asignados',
                'description' => 'Crear y editar productos y precios de las empresas permitidas.',
            ],
            'clients.view' => [
                'label' => 'Ver clientes',
                'description' => 'Consultar clientes de las empresas permitidas.',
            ],
            'clients.manage' => [
                'label' => 'Gestionar clientes',
                'description' => 'Crear y editar clientes de las empresas permitidas.',
            ],
            'valuations.view' => [
                'label' => 'Ver valorizaciones y cotizaciones',
                'description' => 'Consultar valorizaciones y cotizaciones de las empresas permitidas.',
            ],
            'valuations.create' => [
                'label' => 'Crear valorizaciones',
                'description' => 'Crear valorizaciones y generar cotizaciones.',
            ],
            'valuations.unlock' => [
                'label' => 'Desbloquear productos',
                'description' => 'Forzar el desbloqueo de productos y dejar el motivo auditado.',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::definitions());
    }

    public static function label(string $permission): string
    {
        return self::definitions()[$permission]['label'] ?? $permission;
    }

    public static function description(string $permission): string
    {
        return self::definitions()[$permission]['description']
            ?? 'Permiso adicional registrado en el sistema.';
    }
}
