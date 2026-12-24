@if (request()->routeIs('filament.cotizacion.*') && \App\Filament\Resources\Valuations\ValuationResource::canCreate())
    <div class="cz-topbar-controls">
        <a
            href="{{ route('filament.cotizacion.resources.valorizaciones.create') }}"
            wire:navigate
            class="cz-topbar-cta"
            aria-label="Nueva valorización"
            title="Nueva valorización"
        >
            <x-filament::icon icon="heroicon-m-plus" class="cz-topbar-cta__icon" />
            <span>Nueva valorización</span>
        </a>
    </div>
@endif
