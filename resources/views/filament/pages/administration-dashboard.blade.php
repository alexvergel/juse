<x-filament-panels::page>
    <div class="space-y-8">
        <header class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">Resumen del sistema</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                    Indicadores actuales y cambios recientes registrados en ORBIT.
                </p>
            </div>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Actualizado {{ now()->format('d/m/Y H:i') }}
            </p>
        </header>

        @forelse ($metricGroups as $group => $metrics)
            <section aria-labelledby="dashboard-group-{{ $loop->index }}">
                <h3 id="dashboard-group-{{ $loop->index }}" class="mb-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    {{ $group }}
                </h3>
                <dl class="grid grid-cols-2 divide-x divide-y divide-slate-200 border-y border-slate-200 dark:divide-white/10 dark:border-white/10 md:grid-cols-3 xl:grid-cols-4">
                    @foreach ($metrics as $metric)
                        <div class="min-w-0 px-4 py-4 first:pl-0">
                            <dt class="text-sm text-slate-600 dark:text-slate-300">{{ $metric['label'] }}</dt>
                            <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-950 dark:text-white">
                                {{ number_format($metric['value']) }}
                            </dd>
                            <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ $metric['detail'] }}</p>
                        </div>
                    @endforeach
                </dl>
            </section>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300">
                No hay indicadores disponibles para los permisos asignados a tu usuario.
            </p>
        @endforelse

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-white/10 dark:bg-slate-900" aria-labelledby="recent-activity-heading">
            <div class="flex flex-col justify-between gap-1 border-b border-slate-200 px-5 py-4 dark:border-white/10 sm:flex-row sm:items-center">
                <div>
                    <h2 id="recent-activity-heading" class="text-base font-semibold text-slate-950 dark:text-white">Cambios recientes</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Últimas operaciones auditadas en el sistema.</p>
                </div>
            </div>

            @forelse ($recentActivity as $activity)
                <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-3 last:border-0 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <p class="text-sm font-medium text-slate-800 dark:text-slate-100">
                        {{ $activity['description'] }}
                        <span class="font-normal text-slate-600 dark:text-slate-300">por {{ $activity['actor'] }}</span>
                    </p>
                    <time class="shrink-0 text-xs text-slate-500 dark:text-slate-400" datetime="{{ $activity['created_at']?->toIso8601String() }}">
                        {{ $activity['created_at']?->format('d/m/Y H:i') }}
                    </time>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-slate-600 dark:text-slate-300">
                    Aún no hay cambios auditados para mostrar. Las operaciones registradas aparecerán aquí.
                </p>
            @endforelse
        </section>
    </div>
</x-filament-panels::page>
