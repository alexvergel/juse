<nav class="fi-sidebar-orbit-actions" aria-label="Accesos rápidos">
    @if (\App\Filament\Pages\GlobalQuotationSettings::canAccess())
        <a
            href="{{ route('filament.administracion.pages.configuracion') }}"
            class="fi-sidebar-orbit-action"
            title="Configuración"
            aria-label="Configuración"
        >
            <x-filament::icon icon="heroicon-o-cog-6-tooth" class="size-5" />
        </a>
    @endif

    <a
        href="{{ route('home') }}"
        class="fi-sidebar-orbit-action"
        title="Volver a JUNOVA"
        aria-label="Volver a JUNOVA"
    >
        <x-filament::icon icon="heroicon-o-home" class="size-5" />
    </a>
</nav>
