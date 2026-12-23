<x-filament-panels::page>
    @include('filament.components.assignment-board', [
        'byArea' => true,
        'targets' => $areas,
        'target' => $area,
        'rows' => $companies,
        'selected' => $selectedCompanyIds,
        'count' => $matchingCompanyCount,
        'linked' => $assignedCompaniesCount,
        'current' => $companyPage,
        'last' => $lastCompanyPage,
    ])
</x-filament-panels::page>
