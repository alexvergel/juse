@if (\App\Filament\Resources\Valuations\ValuationResource::canCreate())
    <div class="cz-nav-cta">
        <a
            href="{{ route('filament.cotizacion.resources.valorizaciones.create') }}"
            wire:navigate
            class="cz-nav-cta__btn"
        >
            <x-filament::icon icon="heroicon-m-plus" class="cz-nav-cta__icon" />
            <span>Nueva valorización</span>
        </a>
    </div>
@endif
