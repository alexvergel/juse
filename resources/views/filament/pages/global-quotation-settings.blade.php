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
                    Define el tipo de cambio y los valores generales de cotización.
                </p>
            </div>
            {{ $this->form }}
        </section>

        <section class="fi-section rounded-xl border p-5" aria-labelledby="recent-activity-heading">
            <div class="mb-4">
                <h2 id="recent-activity-heading" class="text-base font-semibold text-slate-950 dark:text-white">Cambios recientes</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Últimas operaciones auditadas en el sistema.</p>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-white/10">
                @forelse ($recentActivity as $activity)
                    <div class="flex flex-col gap-1 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-100">
                            {{ $activity['description'] }}
                            <span class="font-normal text-slate-600 dark:text-slate-300">por {{ $activity['actor'] }}</span>
                        </p>
                        <time class="shrink-0 text-xs text-slate-500 dark:text-slate-400" datetime="{{ $activity['created_at']?->toIso8601String() }}">
                            {{ $activity['created_at']?->format('d/m/Y H:i') }}
                        </time>
                    </div>
                @empty
                    <p class="py-2 text-sm text-slate-600 dark:text-slate-300">
                        Aún no hay cambios auditados para mostrar. Las operaciones registradas aparecerán aquí.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
