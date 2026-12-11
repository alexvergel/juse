@php
    $czRoute = request()->route()?->getName() ?? '';
    $czActive = null;

    foreach (filament()->getNavigation() as $czGroup) {
        foreach ($czGroup->getItems() as $czItem) {
            if ($czItem->isActive()) {
                $czActive = $czItem;
                break 2;
            }
        }
    }

    $czPage = match (true) {
        str_ends_with($czRoute, '.create') => 'Nueva valorización',
        str_ends_with($czRoute, '.view') => 'Detalle',
        default => null,
    };
@endphp

@if ($czActive)
    <button type="button" class="cz-location" title="Mostrar menú" aria-label="Estás en {{ $czActive->getLabel() }}. Mostrar menú" x-data x-on:click="$dispatch('cz-nav-set', { collapsed: false })">
        <span class="cz-location__icon" aria-hidden="true">
            {{ \Filament\Support\generate_icon_html($czActive->getActiveIcon() ?? $czActive->getIcon(), attributes: (new \Filament\Support\View\ComponentAttributeBag)->class(['cz-location__svg'])) }}
        </span>
        <span class="cz-location__trail">
            <span class="cz-location__current">{{ $czActive->getLabel() }}</span>
            @if ($czPage)
                <span class="cz-location__sep" aria-hidden="true">/</span>
                <span class="cz-location__page">{{ $czPage }}</span>
            @endif
        </span>
    </button>
@endif
