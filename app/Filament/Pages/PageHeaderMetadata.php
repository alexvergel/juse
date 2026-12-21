<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Filament\Resources\CompanyProducts\Pages\AssignCompanyProducts;
use App\Filament\Resources\CompanyProducts\Pages\ListCompanyProducts;
use App\Filament\Resources\Quotations\QuotationResource;
use Filament\Pages\Page as FilamentPage;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class PageHeaderMetadata
{
    /**
     * @param  array<int, mixed>  $scopes
     * @return array{icon: \BackedEnum|Htmlable|string, subheading: string|null}|null
     */
    public static function resolve(array $scopes): ?array
    {
        $pageClass = self::resolvePageClass($scopes);

        if ($pageClass === null) {
            return null;
        }

        $resourceClass = is_subclass_of($pageClass, ResourcePage::class)
            ? $pageClass::getResource()
            : null;
        $icon = $resourceClass !== null
            ? $resourceClass::getNavigationIcon()
            : $pageClass::getNavigationIcon();

        return [
            'icon' => $icon ?? 'heroicon-o-squares-2x2',
            'subheading' => self::resolveSubheading($pageClass, $resourceClass),
        ];
    }

    /**
     * @param  array<int, mixed>  $scopes
     * @return class-string<FilamentPage>|null
     */
    private static function resolvePageClass(array $scopes): ?string
    {
        foreach ($scopes as $scope) {
            if (is_string($scope) && is_a($scope, FilamentPage::class, true)) {
                return $scope;
            }
        }

        return null;
    }

    /**
     * @param  class-string<FilamentPage>  $pageClass
     */
    private static function resolveSubheading(string $pageClass, ?string $resourceClass): ?string
    {
        return match ($pageClass) {
            AdministrationDashboard::class => 'Resumen del sistema: indicadores actuales de JUNOVA.',
            Dashboard::class => 'Consulta la actividad reciente y accede a clientes, productos y cotizaciones de tus empresas.',
            GlobalQuotationSettings::class => 'Configura los valores de cotización y consulta las últimas operaciones auditadas.',
            CommercialReports::class => 'Analiza valorizaciones y cotizaciones para dar seguimiento a la actividad comercial.',
            AssignCompanyProducts::class => 'Elige la empresa, el rubro y la cantidad. JUNOVA reparte la selección al azar entre las familias del catálogo para que puedas revisarla antes de asignarla.',
            ListCompanyProducts::class => null,
            ViewCompany::class => 'Ficha de empresa: datos tributarios, contactos y operación.',
            default => self::resolveResourceSubheading($pageClass, $resourceClass),
        };
    }

    /**
     * @param  class-string<FilamentPage>  $pageClass
     */
    private static function resolveResourceSubheading(string $pageClass, ?string $resourceClass): ?string
    {
        if ($resourceClass === null) {
            return 'Administra la información de este módulo desde JUNOVA.';
        }

        if ($resourceClass === CompanyResource::class && is_subclass_of($pageClass, ListRecords::class)) {
            return 'Consulta las empresas atendidas y administra sus datos, estado y logotipo.';
        }

        if ($resourceClass === QuotationResource::class && is_subclass_of($pageClass, ListRecords::class)) {
            return 'Consulta las cotizaciones emitidas y accede a su detalle.';
        }

        if (is_subclass_of($pageClass, ListRecords::class)) {
            return "Consulta y administra los registros de {$resourceClass::getPluralModelLabel()}.";
        }

        if (is_subclass_of($pageClass, CreateRecord::class)) {
            return "Añade un nuevo registro a {$resourceClass::getPluralModelLabel()}.";
        }

        if (is_subclass_of($pageClass, EditRecord::class)) {
            return 'Actualiza la información del registro seleccionado.';
        }

        if (is_subclass_of($pageClass, ViewRecord::class)) {
            return 'Consulta el detalle y los datos relacionados del registro.';
        }

        return "Gestiona {$resourceClass::getPluralModelLabel()} en JUNOVA.";
    }
}
