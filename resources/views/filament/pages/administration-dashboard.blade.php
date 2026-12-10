@php
    $metricPresentations = [
        'Empresas' => ['icon' => 'heroicon-o-building-office-2', 'tone' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300'],
        'Áreas' => ['icon' => 'heroicon-o-chart-bar', 'tone' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-400/10 dark:text-indigo-300'],
        'Roles' => ['icon' => 'heroicon-o-shield-check', 'tone' => 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300'],
        'Usuarios' => ['icon' => 'heroicon-o-users', 'tone' => 'bg-blue-50 text-blue-700 dark:bg-blue-400/10 dark:text-blue-300'],
        'Solicitudes pendientes' => ['icon' => 'heroicon-o-clock', 'tone' => 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'],
        'Clientes' => ['icon' => 'heroicon-o-user-group', 'tone' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'],
        'Productos' => ['icon' => 'heroicon-o-cube', 'tone' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300'],
        'Repuestos' => ['icon' => 'heroicon-o-wrench-screwdriver', 'tone' => 'bg-orange-50 text-orange-700 dark:bg-orange-400/10 dark:text-orange-300'],
        'Asignaciones' => ['icon' => 'heroicon-o-link', 'tone' => 'bg-teal-50 text-teal-700 dark:bg-teal-400/10 dark:text-teal-300'],
        'Valorizaciones' => ['icon' => 'heroicon-o-currency-dollar', 'tone' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'],
        'Cotizaciones' => ['icon' => 'heroicon-o-document-text', 'tone' => 'bg-blue-50 text-blue-700 dark:bg-blue-400/10 dark:text-blue-300'],
    ];
@endphp

<x-filament-panels::page>
    <div class="administration-dashboard space-y-8">
        @if (count($metrics) > 0)
            <dl class="grid grid-cols-[repeat(auto-fit,minmax(9.5rem,1fr))] gap-3">
                @foreach ($metrics as $metric)
                    @php($presentation = $metricPresentations[$metric['label']] ?? ['icon' => 'heroicon-o-chart-bar', 'tone' => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200'])
                    <div class="dashboard-metric-card flex min-h-28 min-w-0 items-start justify-between gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="min-w-0">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $metric['label'] }}</dt>
                            <dd class="mt-1 text-xl font-semibold tabular-nums text-slate-950 dark:text-white">
                                {{ number_format($metric['value']) }}
                            </dd>
                            <p class="mt-1 text-xs leading-4 text-slate-500 dark:text-slate-400">{{ $metric['detail'] }}</p>
                        </div>
                        <span class="dashboard-metric-card__icon {{ $presentation['tone'] }}" aria-hidden="true">
                            <x-filament::icon :icon="$presentation['icon']" class="size-5" />
                        </span>
                    </div>
                @endforeach
            </dl>
        @else
            <p class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300">
                No hay indicadores disponibles para los permisos asignados a tu usuario.
            </p>
        @endif

        @if (count($chartGroups) > 0)
            <section class="space-y-4" aria-labelledby="dashboard-charts-heading">
                <div>
                    <h2 id="dashboard-charts-heading" class="text-lg font-semibold text-slate-950 dark:text-white">
                        Análisis gráfico
                    </h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Compara los registros actuales de los módulos disponibles para tu usuario.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    @foreach ($chartGroups as $chartIndex => $chart)
                        @php($chartId = 'administration-dashboard-chart-'.$chartIndex)
                        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-labelledby="{{ $chartId }}-heading">
                            <h3 id="{{ $chartId }}-heading" class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                {{ $chart['title'] }}
                            </h3>

                            <div
                                class="relative mt-3 h-64 min-w-0"
                                role="img"
                                aria-label="Gráfico de barras: {{ $chart['title'] }}."
                                aria-describedby="{{ $chartId }}-description"
                            >
                                <canvas
                                    data-administration-dashboard-chart
                                    data-chart-labels="{{ json_encode($chart['labels'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                    data-chart-values="{{ json_encode($chart['values']) }}"
                                    aria-hidden="true"
                                ></canvas>
                            </div>

                            <div id="{{ $chartId }}-description" class="sr-only">
                                <p>{{ $chart['title'] }}: comparación de registros por categoría.</p>
                                <ul>
                                    @foreach ($chart['labels'] as $metricIndex => $label)
                                        @php($value = $chart['values'][$metricIndex])
                                        <li>
                                            {{ $label }}: {{ number_format($value) }}
                                            {{ $value === 1 ? 'registro' : 'registros' }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <details class="mt-2">
                                <summary class="flex min-h-11 cursor-pointer items-center text-sm font-medium text-cyan-800 underline underline-offset-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 dark:text-cyan-300 dark:focus-visible:outline-cyan-300">
                                    Consultar datos en tabla
                                </summary>
                                <div class="mt-2 overflow-x-auto">
                                    <table class="w-full min-w-[20rem] text-left text-sm">
                                        <caption class="sr-only">{{ $chart['title'] }}: valores actuales</caption>
                                        <thead>
                                            <tr class="border-b border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                                <th scope="col" class="py-2 pr-4 font-medium">Categoría</th>
                                                <th scope="col" class="py-2 text-right font-medium">Registros</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($chart['labels'] as $metricIndex => $label)
                                                <tr class="border-b border-slate-100 text-slate-700 last:border-0 dark:border-slate-800 dark:text-slate-300">
                                                    <th scope="row" class="py-2 pr-4 font-medium">{{ $label }}</th>
                                                    <td class="py-2 text-right tabular-nums">
                                                        {{ number_format($chart['values'][$metricIndex]) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </section>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
