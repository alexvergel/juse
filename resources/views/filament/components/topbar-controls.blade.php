<div
    class="cz-topbar-controls"
    x-data="{
        collapsed: document.documentElement.dataset.czNav === 'collapsed',
        set(value) {
            this.collapsed = value
            document.documentElement.dataset.czNav = value ? 'collapsed' : 'expanded'
            try { window.localStorage.setItem('cz-nav', value ? 'collapsed' : 'expanded') } catch (error) {}
        },
        toggle() { this.set(! this.collapsed) },
    }"
    x-on:cz-nav-set.window="set($event.detail.collapsed)"
    x-on:keydown.alt.m.window.prevent="toggle()"
>
    @if (request()->routeIs('filament.cotizacion.*') && \App\Filament\Resources\Valuations\ValuationResource::canCreate())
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
    @endif

    <div class="cz-appearance" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
        <button
            type="button"
            class="cz-icon-btn"
            title="Apariencia"
            aria-label="Apariencia"
            x-bind:aria-expanded="open.toString()"
            x-on:click="open = ! open"
        >
            <x-filament::icon icon="heroicon-o-swatch" class="size-5" />
        </button>
        <div class="cz-appearance__panel" x-cloak x-show="open" x-transition.opacity.duration.150ms>
            @include('filament.components.theme-toggle')
        </div>
    </div>

    <button
        type="button"
        class="cz-icon-btn cz-collapse-btn"
        x-on:click="toggle()"
        x-bind:aria-expanded="(! collapsed).toString()"
        x-bind:title="collapsed ? 'Mostrar menú (Alt + M)' : 'Ocultar menú (Alt + M)'"
        x-bind:aria-label="collapsed ? 'Mostrar menú' : 'Ocultar menú'"
    >
        <x-filament::icon icon="heroicon-o-chevron-double-up" class="size-5 cz-collapse-btn__up" x-show="! collapsed" />
        <x-filament::icon icon="heroicon-o-chevron-double-down" class="size-5 cz-collapse-btn__down" x-cloak x-show="collapsed" />
    </button>
</div>
