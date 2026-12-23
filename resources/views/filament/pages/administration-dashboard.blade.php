<x-filament-panels::page>
    <div class="administration-dashboard ja-home">
        <div class="ja-kpis">
            @foreach (['Empresas', 'Empleados', 'Clientes', 'Solicitudes pendientes'] as $label)
                @if ($metrics->has($label))
                    <a href="{{ url('administracion/'.$links[$label]) }}" class="ja-box ja-kpi" wire:navigate>
                        <span>{{ $label }}</span>
                        <strong>{{ number_format($metrics[$label]['value']) }}</strong>
                        <x-filament::icon icon="heroicon-m-arrow-up-right" class="size-4"/>
                    </a>
                @endif
            @endforeach
        </div>
        <div class="ja-panels">
            @if ($pending !== null)
                <section class="ja-box">
                    <h2>Solicitudes de acceso</h2>
                    @forelse ($pending as $person)
                        <a class="ja-line" href="{{ url('administracion/empleados/aprobaciones') }}" wire:navigate>
                            <span>{{ $person->name }} · {{ $person->created_at->format('d/m') }}</span><b>Revisar →</b>
                        </a>
                    @empty
                        <p class="ja-clear">Todas las solicitudes están atendidas.</p>
                    @endforelse
                    <a class="ja-link" href="{{ url('administracion/empleados/aprobaciones') }}" wire:navigate>Ver aprobaciones →</a>
                </section>
            @endif
            @if ($actions)
                <section class="ja-box">
                    <h2>Acciones rápidas</h2>
                    <div class="ja-actions">
                        @foreach ($actions as $label => $path)
                            <a href="{{ url('administracion/'.$path) }}" wire:navigate>{{ $label }} <span aria-hidden="true">↗</span></a>
                        @endforeach
                    </div>
                </section>
            @endif
            @foreach (['Catálogo' => ['Productos', 'Repuestos', 'Asignaciones'], 'Organización' => ['Áreas','Roles','Administradores']] as $heading => $keys)
                @if ($metrics->only($keys)->isNotEmpty())
                    <section class="ja-box">
                        <h2>{{ $heading }}</h2>
                        @foreach ($metrics->only($keys) as $metric)
                            <a class="ja-line" href="{{ url('administracion/'.$links[$metric['label']]) }}" wire:navigate>
                                {{ $metric['label'] }} <b>{{ number_format($metric['value']) }}</b>
                            </a>
                        @endforeach
                    </section>
                @endif
            @endforeach
            @if ($adminInfo)
                <section class="ja-box">
                    <h2>Estado del sistema</h2>
                    @foreach ($adminInfo as $name => $value)
                        <div class="ja-line">{{ $name }} <b>{{ $value }}</b></div>
                    @endforeach
                </section>
            @endif
            @if ($metrics->has('Valorizaciones del mes') || $metrics->has('Cotizaciones del mes'))
                <section class="ja-box">
                    <h2>Operación · {{ now()->locale('es')->translatedFormat('F Y') }}</h2>
                    @foreach ($metrics->only(['Valorizaciones del mes','Valorizado PEN del mes','Cotizaciones del mes']) as $metric)
                        <div class="ja-line">{{ $metric['label'] }} <b>{{ str_contains($metric['label'], 'PEN') ? 'S/ '.number_format($metric['value'], 2) : number_format($metric['value']) }}</b></div>
                    @endforeach
                    <small>Las cotizaciones excluyen borradores y versiones reemplazadas.</small>
                </section>
            @endif
        </div>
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
