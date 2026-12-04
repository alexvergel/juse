<span class="flex items-center gap-2.5">
    <x-juse-mark class="size-9 rounded-xl bg-white p-1.5" />
    @unless (request()->routeIs('filament.cotizacion.auth.login', 'filament.administracion.auth.login'))
        <span class="text-sm font-extrabold tracking-[0.12em] text-white">ORBIT</span>
    @endunless
</span>
