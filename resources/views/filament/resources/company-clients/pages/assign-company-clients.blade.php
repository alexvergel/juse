<x-filament-panels::page>
    @include('filament.components.assignment-board', [
        'byArea' => false,
        'targets' => $companies,
        'target' => $company,
        'rows' => $clients,
        'selected' => $selectedClientIds,
        'count' => $matchingClientCount,
        'linked' => $assignedClientsCount,
        'current' => $clientPage,
        'last' => $lastClientPage,
    ])
</x-filament-panels::page>
