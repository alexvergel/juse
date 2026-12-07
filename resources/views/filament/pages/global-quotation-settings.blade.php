<x-filament-panels::page>
    <div class="space-y-6">
        <section class="fi-section rounded-xl border p-5">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Apariencia</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Cambia entre el tema claro y oscuro del sistema.
                    </p>
                </div>
                <x-theme-toggle variant="sidebar" />
            </div>
        </section>

        <section class="fi-section rounded-xl border p-5">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-950 dark:text-white">Cotización</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Define los valores generales que se aplican a las empresas.
                </p>
            </div>
            {{ $this->form }}
        </section>
    </div>
</x-filament-panels::page>
