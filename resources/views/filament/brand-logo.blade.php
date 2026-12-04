<span class="flex items-center gap-2.5">
    <x-juse-mark
        :alt="request()->routeIs('filament.cotizacion.auth.login', 'filament.administracion.auth.login') ? 'ORBIT' : ''"
        class="orbit-logo-image--inverse size-9"
    />
    @unless (request()->routeIs('filament.cotizacion.auth.login', 'filament.administracion.auth.login'))
        <span class="text-sm font-extrabold tracking-[0.12em] text-white">ORBIT</span>
    @endunless
</span>
