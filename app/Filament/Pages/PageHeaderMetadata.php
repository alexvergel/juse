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
            \App\Filament\Marketing\Pages\MarketingFormatsPage::class => 'Gestiona los archivos de Excel que usa cada empresa para generar sus documentos.',
            \App\Filament\Marketing\Pages\MarketingDashboard::class => 'Resumen de enlaces de diseño, formatos y recursos de empresas y clientes.',
            \App\Filament\Marketing\Pages\MarketingCompaniesPage::class => 'Gestiona y abre directamente los enlaces de diseño, formatos y recursos de cada empresa.',
            \App\Filament\Marketing\Pages\MarketingClientsPage::class => 'Gestiona y abre directamente los enlaces de diseño, formatos y recursos de cada cliente.',
            \App\Filament\Sistemas\Pages\SystemsDashboard::class => 'Atiende incidencias y controla los equipos y servicios de cada empresa.',
            AdministrationDashboard::class => 'Resumen del sistema: indicadores actuales de JUNOVA.',
            Dashboard::class => 'Consulta la actividad reciente y accede a clientes, productos y cotizaciones de tus empresas.',
            GlobalQuotationSettings::class => 'Administra la cotización, la API de Perú, las copias de seguridad y la actividad del sistema.',
            SystemReports::class => 'Filtra los registros del sistema y descarga reportes en Excel o PDF.',
            CommercialReports::class => 'Analiza valorizaciones y cotizaciones para dar seguimiento a la actividad comercial.',
            AssignCompanyProducts::class => 'Genera una selección aleatoria equilibrada por familia y revísala antes de asignar.',
            \App\Filament\Resources\AreaCompanyAssignments\Pages\AssignAreaCompanies::class,
            \App\Filament\Resources\CompanyClients\Pages\AssignCompanyClients::class,
            \App\Filament\Resources\Employees\Pages\CreateEmployee::class => null,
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
