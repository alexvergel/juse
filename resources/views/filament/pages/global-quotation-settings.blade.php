<x-filament-panels::page>
    <div
        x-data="{
            get hasChanges() {
                return Object.entries(this.$wire.originalSettings).some(([key, value]) =>
                    value == null || this.$wire.data[key] == null || this.$wire.data[key] === ''
                        ? String(this.$wire.data[key] ?? '') !== String(value ?? '')
                        : Number(this.$wire.data[key]) !== Number(value)
                )
            },
            activeSection: $wire.entangle('activeSection'),
            init() {
                const availableSections = ['cotizacion', 'apis', 'backups', 'auditoria'];
                const url = new URL(window.location.href);
                const rawHash = url.hash.slice(1);
                const rawQuery = url.searchParams.get('section');
                const normalize = (value) => (value === 'api-peru' ? 'apis' : value);
                const hashSection = normalize(rawHash);
                const querySection = normalize(rawQuery);
                const section = availableSections.includes(hashSection) ? hashSection : querySection;

                if (availableSections.includes(section)) {
                    this.activeSection = section;
                }

                if (url.searchParams.has('section')) {
                    window.setTimeout(() => {
                        const currentUrl = new URL(window.location.href);
                        currentUrl.searchParams.delete('section');

                        if (availableSections.includes(section)) {
                            currentUrl.hash = section;
                        }

                        window.history.replaceState({}, '', currentUrl.toString());
                    }, 0);
                }
            },
            selectSection(section) {
                this.activeSection = section;
                const url = new URL(window.location.href);
                url.searchParams.delete('section');
                url.hash = section;
                window.history.replaceState({}, '', url.toString());
            },
        }"
        x-on:beforeunload.window="if (hasChanges) { $event.preventDefault(); $event.returnValue = true }"
        x-on:livewire:navigate.document="if (hasChanges && !confirm('Hay cambios sin guardar. ¿Salir de Configuración?')) $event.preventDefault()"
        class="grid gap-5 xl:grid-cols-[13rem_minmax(0,1fr)]"
    >
        <aside class="fi-section h-fit rounded-xl border p-3" aria-label="Apartados de configuración">
            <p class="px-3 py-2 text-sm font-semibold text-slate-950 dark:text-white">Apartados</p>
            <nav class="grid grid-cols-2 gap-1 lg:grid-cols-4 xl:flex xl:flex-col" aria-label="Configuración">
                <button
                    type="button"
                    x-on:click="selectSection('cotizacion')"
                    x-bind:aria-pressed="(activeSection === 'cotizacion').toString()"
                    x-bind:class="activeSection === 'cotizacion'
                        ? 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300'
                        : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5'"
                    aria-controls="settings-section-cotizacion"
                    class="inline-flex min-h-11 w-full min-w-0 items-center rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Cotización
                </button>
                <button
                    type="button"
                    x-on:click="selectSection('apis')"
                    x-bind:aria-pressed="(activeSection === 'apis').toString()"
                    x-bind:class="activeSection === 'apis'
                        ? 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300'
                        : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5'"
                    aria-controls="settings-section-apis"
                    class="inline-flex min-h-11 w-full min-w-0 items-center rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    APIs
                </button>
                <button
                    type="button"
                    x-on:click="selectSection('backups')"
                    x-bind:aria-pressed="(activeSection === 'backups').toString()"
                    x-bind:class="activeSection === 'backups'
                        ? 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300'
                        : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5'"
                    aria-controls="settings-section-backups"
                    class="inline-flex min-h-11 w-full min-w-0 items-center rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Respaldos
                </button>
                <button
                    type="button"
                    x-on:click="selectSection('auditoria')"
                    x-bind:aria-pressed="(activeSection === 'auditoria').toString()"
                    x-bind:class="activeSection === 'auditoria'
                        ? 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300'
                        : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5'"
                    aria-controls="settings-section-auditoria"
                    class="inline-flex min-h-11 w-full min-w-0 items-center rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    Auditoría
                </button>
            </nav>
        </aside>

        <main class="min-w-0">
            <section
                id="settings-section-cotizacion"
                x-show="activeSection === 'cotizacion'"
                @if ($this->activeSection !== 'cotizacion') x-cloak @endif
                aria-labelledby="settings-heading-cotizacion"
                class="space-y-4"
            >
                <header class="fi-section flex items-start gap-3 rounded-xl border p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-banknotes" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="settings-heading-cotizacion" class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">Cotización</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Define los valores generales que se aplican al crear una valorización.
                        </p>
                    </div>
                </header>

                <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,28rem)_minmax(0,1fr)]">
                    <div class="space-y-4">
                        <section class="fi-section rounded-xl border p-5" aria-label="Parámetros de cotización">
                            <p class="ja-notice">La configuración es global. El IGV y el bloqueo se sincronizarán con {{ $companyCount }} empresas. Las cotizaciones emitidas conservan sus valores.</p>
                            <p x-cloak x-show="hasChanges" role="status">Cambios sin guardar</p>
                            {{ $this->form }}
                            @if ($review)
                                <div class="ja-box" role="region" aria-label="Confirmar cambios">
                                    <h2>Aplicar a {{ $companyCount }} empresas</h2>
                                    @foreach ($fieldNames as $key => $name)
                                        <div class="ja-line"><span>{{ $name }}</span><b>{{ $originalSettings[$key] ?? '—' }} → {{ $review[$key] ?? '—' }}</b></div>
                                    @endforeach
                                    <div class="ja-actions">
                                        <x-filament::button color="gray" wire:click="cancelReview">Cancelar</x-filament::button>
                                        <x-filament::button wire:click="save" wire:loading.attr="disabled">Confirmar actualización</x-filament::button>
                                    </div>
                                </div>
                            @endif
                            <details class="ja-details">
                                <summary>Historial de configuración</summary>
                                @forelse ($settingHistory as $version)
                                    <div class="ja-line"><span>{{ $version->created_at->format('d/m/Y H:i') }} · {{ $version->causer?->name ?? 'Sistema' }}</span>
                                        <button type="button" class="ja-link" wire:click="restoreVersion({{ $version->id }})">Cargar valores anteriores</button>
                                    </div>
                                @empty
                                    <p>Los cambios aparecerán aquí al confirmar una actualización.</p>
                                @endforelse
                            </details>
                        </section>

                        <section class="fi-section rounded-xl border p-5" aria-label="Consultar tipo de cambio">
                            <div class="flex flex-col gap-1">
                                <h3 class="text-base font-semibold text-slate-950 dark:text-white">Consultar tipo de cambio</h3>
                                <p class="text-xs text-slate-600 dark:text-slate-300">
                                    Consulta el valor de venta en API Perú usando tu contraseña. El resultado se carga arriba; guárdalo para aplicarlo.
                                </p>
                            </div>

                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <label class="grid gap-1">
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Fecha</span>
                                    <input
                                        type="date"
                                        wire:model="exchangeDate"
                                        max="{{ now()->toDateString() }}"
                                        class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                                    >
                                    @error('exchangeDate')
                                        <span class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</span>
                                    @enderror
                                </label>

                                <label class="grid gap-1">
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Contraseña</span>
                                    <input
                                        type="password"
                                        wire:model="exchangePassword"
                                        autocomplete="current-password"
                                        class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                                    >
                                    @error('exchangePassword')
                                        <span class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</span>
                                    @enderror
                                </label>

                                <div class="flex justify-end pt-1 sm:col-span-2">
                                    <x-filament::button
                                        type="button"
                                        wire:click="lookupExchangeRate"
                                        wire:loading.attr="disabled"
                                        wire:target="lookupExchangeRate"
                                        icon="heroicon-o-arrow-path"
                                        class="w-full sm:w-auto"
                                    >
                                        <span wire:loading.remove wire:target="lookupExchangeRate">Consultar tipo de cambio</span>
                                        <span wire:loading wire:target="lookupExchangeRate">Consultando…</span>
                                    </x-filament::button>
                                </div>
                            </div>

                            @if ($exchangeRateError)
                                <p class="mt-3 text-sm text-danger-600 dark:text-danger-400" role="alert">{{ $exchangeRateError }}</p>
                            @endif
                        </section>
                    </div>

                <section
                    class="fi-section min-w-0 rounded-xl border p-5"
                    aria-label="Evolución del tipo de cambio"
                    x-data="{
                        allPoints: @js($exchangeRateHistory['points']),
                        currentRate: @js($exchangeRateHistory['current']),
                        currencyMode: 'PEN',
                        range: '1M',
                        showAllRows: false,
                        hoveredIndex: null,
                        ranges: [
                            { id: '1D', label: '1D', days: 1 },
                            { id: '5D', label: '5D', days: 5 },
                            { id: '1M', label: '1M', days: 30 },
                            { id: '1A', label: '1A', days: 365 },
                            { id: 'MAX', label: 'Máx.', days: null },
                        ],
                        get currencyPrefix() {
                            return this.currencyMode === 'USD' ? '$ ' : 'S/ ';
                        },
                        get decimals() {
                            return this.currencyMode === 'USD' ? 4 : 3;
                        },
                        convertRate(rate) {
                            const numeric = Number(rate);
                            if (this.currencyMode === 'USD') {
                                return numeric > 0 ? 1 / numeric : 0;
                            }
                            return numeric;
                        },
                        get filteredPoints() {
                            const selected = this.ranges.find(r => r.id === this.range);
                            if (!selected || !selected.days || this.allPoints.length <= 1) {
                                return this.allPoints;
                            }
                            const cutoff = Date.now() - (selected.days * 86400 * 1000);
                            const inside = this.allPoints.filter(p => p.timestamp >= cutoff);
                            if (inside.length >= 2) {
                                return inside;
                            }
                            return this.allPoints.slice(-Math.min(2, this.allPoints.length));
                        },
                        get chartGeometry() {
                            const pts = this.filteredPoints;
                            const width = 680;
                            const height = 210;
                            const padLeft = 56;
                            const padRight = 18;
                            const padTop = 16;
                            const padBottom = 30;
                            const plotW = width - padLeft - padRight;
                            const plotH = height - padTop - padBottom;

                            const rates = pts.map(p => this.convertRate(p.rate));
                            let minRate = Math.min(...rates);
                            let maxRate = Math.max(...rates);
                            const spread = maxRate - minRate;
                            const fallbackMargin = this.currencyMode === 'USD' ? 0.01 : 0.05;
                            const margin = spread > 0.0001 ? spread * 0.18 : fallbackMargin;
                            minRate = Math.max(0, minRate - margin);
                            maxRate = maxRate + margin;

                            const ticks = [];
                            const tickCount = 4;
                            for (let i = 0; i <= tickCount; i++) {
                                const val = minRate + ((maxRate - minRate) * (i / tickCount));
                                const y = padTop + plotH - ((val - minRate) / (maxRate - minRate)) * plotH;
                                ticks.push({ value: val.toFixed(this.decimals), y });
                            }

                            const coords = pts.map((p, idx) => {
                                const converted = this.convertRate(p.rate);
                                const x = pts.length === 1
                                    ? padLeft + plotW / 2
                                    : padLeft + (idx / (pts.length - 1)) * plotW;
                                const y = padTop + plotH - ((converted - minRate) / (maxRate - minRate)) * plotH;
                                return { ...p, displayRate: converted, x, y, idx };
                            });

                            const linePath = coords.map((c, i) => `${i === 0 ? 'M' : 'L'} ${c.x.toFixed(1)} ${c.y.toFixed(1)}`).join(' ');
                            const baselineY = padTop + plotH;
                            const areaPath = coords.length > 1
                                ? `${linePath} L ${coords[coords.length - 1].x.toFixed(1)} ${baselineY.toFixed(1)} L ${coords[0].x.toFixed(1)} ${baselineY.toFixed(1)} Z`
                                : '';

                            const xLabels = [];
                            if (coords.length === 1) {
                                xLabels.push({ label: coords[0].dateLabel, x: coords[0].x });
                            } else if (coords.length <= 4) {
                                coords.forEach(c => xLabels.push({ label: c.dateLabel, x: c.x }));
                            } else {
                                const step = Math.floor((coords.length - 1) / 3);
                                const indices = [0, step, step * 2, coords.length - 1];
                                [...new Set(indices)].forEach(i => xLabels.push({ label: coords[i].dateLabel, x: coords[i].x }));
                            }

                            const firstRate = this.convertRate(pts[0]?.rate ?? this.currentRate);
                            const lastRate = this.convertRate(pts[pts.length - 1]?.rate ?? this.currentRate);
                            const periodDelta = lastRate - firstRate;

                            return {
                                width,
                                height,
                                padLeft,
                                padRight,
                                baselineY,
                                ticks,
                                coords,
                                linePath,
                                areaPath,
                                xLabels,
                                lastCoord: coords[coords.length - 1] ?? null,
                                periodDelta,
                            };
                        },
                        formatRate(val) {
                            return Number(val).toFixed(this.decimals);
                        },
                        formatDelta(val) {
                            if (val === null || Math.abs(val) < 0.000001) return (0).toFixed(this.decimals);
                            return (val > 0 ? '+' : '') + Number(val).toFixed(this.decimals);
                        },
                        rowDelta(prevRate, nextRate) {
                            if (prevRate === null) return null;
                            return this.convertRate(nextRate) - this.convertRate(prevRate);
                        }
                    }"
                >
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-baseline gap-2.5">
                                <h3 class="text-base font-semibold text-slate-950 dark:text-white">Evolución del tipo de cambio</h3>
                                <span class="text-lg font-semibold tabular-nums text-slate-900 dark:text-white" x-text="currencyPrefix + formatRate(convertRate(currentRate))"></span>
                                <template x-if="filteredPoints.length > 1">
                                    <span
                                        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium tabular-nums"
                                        x-bind:class="chartGeometry.periodDelta > 0.000001
                                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                            : (chartGeometry.periodDelta < -0.000001
                                                ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                                                : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300')"
                                        x-text="formatDelta(chartGeometry.periodDelta) + ' en el periodo'"
                                    ></span>
                                </template>
                            </div>
                            <p class="mt-0.5 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                <span>1 USD = S/ {{ number_format($exchangeRateHistory['current'], 3) }}</span>
                                <span class="mx-1.5" aria-hidden="true">·</span>
                                <span>1 PEN = $ {{ $exchangeRateHistory['current'] > 0 ? number_format(1 / $exchangeRateHistory['current'], 4) : '0.0000' }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex w-fit items-center gap-1 rounded-full bg-slate-100 p-1 dark:bg-white/5" role="group" aria-label="Moneda de visualización">
                                <button
                                    type="button"
                                    x-on:click="currencyMode = 'PEN'; hoveredIndex = null"
                                    x-bind:aria-pressed="(currencyMode === 'PEN').toString()"
                                    x-bind:class="currencyMode === 'PEN'
                                        ? 'bg-white text-slate-950 shadow-sm dark:bg-white/15 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                                    class="rounded-full px-2.5 py-1 text-xs font-medium transition-colors"
                                >
                                    S/ PEN
                                </button>
                                <button
                                    type="button"
                                    x-on:click="currencyMode = 'USD'; hoveredIndex = null"
                                    x-bind:aria-pressed="(currencyMode === 'USD').toString()"
                                    x-bind:class="currencyMode === 'USD'
                                        ? 'bg-white text-slate-950 shadow-sm dark:bg-white/15 dark:text-white'
                                        : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                                    class="rounded-full px-2.5 py-1 text-xs font-medium transition-colors"
                                >
                                    $ USD
                                </button>
                            </div>

                            <div class="inline-flex w-fit items-center gap-1 rounded-full bg-slate-100 p-1 dark:bg-white/5" role="group" aria-label="Rango de tiempo">
                                <template x-for="item in ranges" :key="item.id">
                                    <button
                                        type="button"
                                        x-on:click="range = item.id; hoveredIndex = null"
                                        x-bind:aria-pressed="(range === item.id).toString()"
                                        x-bind:class="range === item.id
                                            ? 'bg-white text-slate-950 shadow-sm dark:bg-white/15 dark:text-white'
                                            : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                                        class="rounded-full px-2.5 py-1 text-xs font-medium transition-colors"
                                        x-text="item.label"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="relative mt-4">
                        <template x-if="filteredPoints.length < 2">
                            <div class="flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center dark:border-white/10 dark:bg-white/[0.02]">
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
                                    Valor vigente: <span class="tabular-nums font-semibold" x-text="currencyPrefix + formatRate(convertRate(currentRate))"></span>
                                </p>
                                <p class="mt-1 max-w-md text-xs text-slate-500 dark:text-slate-400">
                                    Cuando actualices el tipo de cambio y confirmes los cambios, aquí se graficará la tendencia histórica.
                                </p>
                            </div>
                        </template>

                        <template x-if="filteredPoints.length >= 2">
                            <div class="relative">
                                <svg
                                    x-bind:viewBox="`0 0 ${chartGeometry.width} ${chartGeometry.height}`"
                                    class="h-52 w-full overflow-visible select-none"
                                    role="img"
                                    aria-label="Gráfico de evolución del tipo de cambio"
                                >
                                    <defs>
                                        <linearGradient id="exchangeRateAreaFill" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#10b981" stop-opacity="0.28" />
                                            <stop offset="100%" stop-color="#10b981" stop-opacity="0.0" />
                                        </linearGradient>
                                    </defs>

                                    <template x-for="(tick, idx) in chartGeometry.ticks" :key="'tick-' + idx">
                                        <g>
                                            <line
                                                x1="56"
                                                x-bind:x2="chartGeometry.width - chartGeometry.padRight"
                                                x-bind:y1="tick.y"
                                                x-bind:y2="tick.y"
                                                class="stroke-slate-200 dark:stroke-white/10"
                                                stroke-width="1"
                                            />
                                            <text
                                                x="48"
                                                x-bind:y="tick.y + 4"
                                                text-anchor="end"
                                                class="fill-slate-500 text-[11px] tabular-nums dark:fill-slate-400"
                                                x-text="tick.value"
                                            ></text>
                                        </g>
                                    </template>

                                    <path
                                        x-bind:d="chartGeometry.areaPath"
                                        fill="url(#exchangeRateAreaFill)"
                                    />

                                    <path
                                        x-bind:d="chartGeometry.linePath"
                                        fill="none"
                                        stroke="#10b981"
                                        stroke-width="2.25"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />

                                    <template x-for="(xl, idx) in chartGeometry.xLabels" :key="'xlabel-' + idx">
                                        <g>
                                            <line
                                                x-bind:x1="xl.x"
                                                x-bind:x2="xl.x"
                                                x-bind:y1="chartGeometry.baselineY"
                                                x-bind:y2="chartGeometry.baselineY + 4"
                                                class="stroke-slate-300 dark:stroke-white/15"
                                                stroke-width="1"
                                            />
                                            <text
                                                x-bind:x="xl.x"
                                                x-bind:y="chartGeometry.baselineY + 18"
                                                text-anchor="middle"
                                                class="fill-slate-500 text-[11px] dark:fill-slate-400"
                                                x-text="xl.label"
                                            ></text>
                                        </g>
                                    </template>

                                    <template x-if="hoveredIndex !== null && chartGeometry.coords[hoveredIndex]">
                                        <line
                                            x-bind:x1="chartGeometry.coords[hoveredIndex].x"
                                            x-bind:x2="chartGeometry.coords[hoveredIndex].x"
                                            y1="16"
                                            x-bind:y2="chartGeometry.baselineY"
                                            class="stroke-slate-400/70 dark:stroke-white/25"
                                            stroke-width="1"
                                            stroke-dasharray="3 3"
                                        />
                                    </template>

                                    <template x-if="chartGeometry.lastCoord">
                                        <g>
                                            <circle
                                                x-bind:cx="chartGeometry.lastCoord.x"
                                                x-bind:cy="chartGeometry.lastCoord.y"
                                                r="7"
                                                fill="#10b981"
                                                fill-opacity="0.2"
                                            />
                                            <circle
                                                x-bind:cx="chartGeometry.lastCoord.x"
                                                x-bind:cy="chartGeometry.lastCoord.y"
                                                r="4"
                                                fill="#10b981"
                                            />
                                        </g>
                                    </template>

                                    <template x-for="pt in chartGeometry.coords" :key="'hit-' + pt.id">
                                        <circle
                                            x-bind:cx="pt.x"
                                            x-bind:cy="pt.y"
                                            r="12"
                                            fill="transparent"
                                            class="cursor-pointer"
                                            x-on:mouseenter="hoveredIndex = pt.idx"
                                            x-on:mouseleave="hoveredIndex = null"
                                        />
                                    </template>

                                    <template x-if="hoveredIndex !== null && chartGeometry.coords[hoveredIndex]">
                                        <circle
                                            x-bind:cx="chartGeometry.coords[hoveredIndex].x"
                                            x-bind:cy="chartGeometry.coords[hoveredIndex].y"
                                            r="4.5"
                                            fill="#10b981"
                                            stroke="#ffffff"
                                            stroke-width="1.5"
                                        />
                                    </template>
                                </svg>

                                <template x-if="hoveredIndex !== null && chartGeometry.coords[hoveredIndex]">
                                    <div
                                        class="pointer-events-none absolute top-2 right-2 rounded-lg border border-slate-200 bg-white/95 px-3 py-2 text-xs shadow-sm backdrop-blur dark:border-white/10 dark:bg-slate-900/95"
                                    >
                                        <p class="font-semibold tabular-nums text-slate-950 dark:text-white" x-text="currencyPrefix + formatRate(chartGeometry.coords[hoveredIndex].displayRate)"></p>
                                        <p class="mt-0.5 text-slate-500 dark:text-slate-400" x-text="chartGeometry.coords[hoveredIndex].fullDate"></p>
                                        <p class="text-slate-500 dark:text-slate-400" x-text="chartGeometry.coords[hoveredIndex].causer"></p>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="mt-5 border-t border-slate-200/80 pt-4 dark:border-white/10">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-sm font-semibold text-slate-950 dark:text-white">Historial de cambios del tipo de cambio</h4>
                            @if (count($exchangeRateHistory['tableRows']) > 5)
                                <button
                                    type="button"
                                    x-on:click="showAllRows = !showAllRows"
                                    class="text-xs font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400"
                                    x-text="showAllRows ? 'Ver recientes' : 'Ver todos ({{ count($exchangeRateHistory['tableRows']) }})'"
                                ></button>
                            @endif
                        </div>

                        @if ($exchangeRateHistory['tableRows'] === [])
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                                Aún no se registran modificaciones en el tipo de cambio.
                            </p>
                        @else
                            <div class="mt-3 overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-xs font-medium text-slate-500 dark:border-white/10 dark:text-slate-400">
                                            <th class="py-2 pr-4">Fecha y hora</th>
                                            <th class="py-2 px-4 text-right">Anterior</th>
                                            <th class="py-2 px-4 text-right">Nuevo</th>
                                            <th class="py-2 px-4 text-right">Variación</th>
                                            <th class="py-2 pl-4">Responsable</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                        @foreach ($exchangeRateHistory['tableRows'] as $index => $row)
                                            <tr
                                                @if ($index >= 5) x-show="showAllRows" x-cloak @endif
                                                class="text-slate-700 dark:text-slate-200"
                                            >
                                                <td class="whitespace-nowrap py-2.5 pr-4 text-xs tabular-nums text-slate-600 dark:text-slate-300">
                                                    {{ $row['date'] }}
                                                </td>
                                                <td class="whitespace-nowrap py-2.5 px-4 text-right text-xs tabular-nums text-slate-500 dark:text-slate-400">
                                                    @if ($row['previousRate'] !== null)
                                                        <span x-text="currencyPrefix + formatRate(convertRate({{ $row['previousRate'] }}))">S/ {{ number_format($row['previousRate'], 3) }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap py-2.5 px-4 text-right text-xs font-semibold tabular-nums text-slate-950 dark:text-white">
                                                    <span x-text="currencyPrefix + formatRate(convertRate({{ $row['rate'] }}))">S/ {{ number_format($row['rate'], 3) }}</span>
                                                </td>
                                                <td class="whitespace-nowrap py-2.5 px-4 text-right text-xs tabular-nums">
                                                    @if ($row['delta'] === null || abs($row['delta']) < 0.000001)
                                                        <span class="text-slate-400">—</span>
                                                    @else
                                                        @php($prevVal = $row['previousRate'] ?? 'null')
                                                        <span
                                                            class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                                            x-bind:class="rowDelta({{ $prevVal }}, {{ $row['rate'] }}) > 0.000001
                                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                                : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'"
                                                            x-text="formatDelta(rowDelta({{ $prevVal }}, {{ $row['rate'] }}))"
                                                        >{{ ($row['delta'] > 0 ? '+' : '').number_format($row['delta'], 3) }}</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 pl-4 text-xs text-slate-600 dark:text-slate-300">
                                                    {{ $row['causer'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
                </div>
            </section>

            <section
                id="settings-section-apis"
                x-show="activeSection === 'apis'"
                @if ($this->activeSection !== 'apis') x-cloak @endif
                aria-labelledby="settings-heading-apis"
                class="space-y-4"
            >
                <header class="fi-section flex items-start gap-3 rounded-xl border p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-globe-alt" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="settings-heading-apis" class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">APIs</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Integraciones externas conectadas al sistema y acceso directo a los portales de cada proveedor.
                        </p>
                    </div>
                </header>

                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($apiIntegrations as $integration)
                        <article class="fi-section flex flex-col justify-between rounded-xl border p-5">
                            <div class="space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-base font-semibold text-slate-950 dark:text-white">{{ $integration['name'] }}</h3>
                                        <p class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $integration['accountTitle'] }}</p>
                                    </div>

                                    @if ($integration['configured'])
                                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                            Configurada
                                        </span>
                                    @else
                                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                            <span class="size-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            Sin clave configurada
                                        </span>
                                    @endif
                                </div>

                                <p class="text-sm text-slate-600 dark:text-slate-300">
                                    {{ $integration['description'] }}
                                </p>

                                <div class="space-y-1.5">
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Funciones disponibles</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($integration['capabilities'] as $capability)
                                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 dark:bg-white/10 dark:text-slate-200">
                                                {{ $capability }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="rounded-lg bg-slate-50 px-3 py-2.5 text-xs text-slate-600 dark:bg-white/[0.03] dark:text-slate-300">
                                    <span class="font-medium text-slate-700 dark:text-slate-200">Uso en el sistema:</span>
                                    {{ $integration['usedIn'] }}
                                </div>
                            </div>

                            <div class="mt-5 flex flex-col gap-3 border-t border-slate-200/80 pt-4 dark:border-white/10">
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    El consumo y el límite de consultas se revisan directamente en el portal del proveedor. JUNOVA no expone tu clave de API.
                                </p>
                                <div>
                                    <x-filament::button
                                        tag="a"
                                        href="{{ $integration['portalUrl'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        icon="heroicon-o-arrow-top-right-on-square"
                                        class="w-full sm:w-auto"
                                    >
                                        {{ $integration['portalLabel'] }}
                                    </x-filament::button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <section
                id="settings-section-backups"
                x-show="activeSection === 'backups'"
                @if ($this->activeSection !== 'backups') x-cloak @endif
                aria-labelledby="settings-heading-backups"
                class="space-y-4"
            >
                <header class="fi-section flex items-start gap-3 rounded-xl border p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-archive-box" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="settings-heading-backups" class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">Copias de seguridad</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Crea y descarga copias de seguridad de la base de datos.
                        </p>
                    </div>
                </header>

                @livewire(\App\Filament\Pages\BackupManager::class, ['embedded' => true, 'lazy' => true])
            </section>

            <section
                id="settings-section-auditoria"
                x-show="activeSection === 'auditoria'"
                @if ($this->activeSection !== 'auditoria') x-cloak @endif
                aria-labelledby="settings-heading-auditoria"
                class="space-y-5"
            >
                <header class="fi-section flex flex-col justify-between gap-4 rounded-xl border p-5 lg:flex-row lg:items-center">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300" aria-hidden="true">
                            <x-filament::icon icon="heroicon-o-clipboard-document-list" class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <h2 id="settings-heading-auditoria" class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">Auditoría</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                Consulta y filtra las operaciones registradas en el sistema.
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                        <button
                            type="button"
                            wire:click="clearFilters"
                            class="fi-btn inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold"
                        >
                            <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" />
                            Limpiar filtros
                        </button>
                    </div>
                </header>

                <section class="fi-section overflow-hidden rounded-xl border p-0" aria-labelledby="audit-filters-heading">
                    <header class="border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                        <h3 id="audit-filters-heading" class="text-base font-semibold text-slate-950 dark:text-white">Filtros</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Refina los resultados por fecha, usuario, acción o registro.
                        </p>
                    </header>

                    <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                        <div class="min-w-0">
                            <label for="audit-date-from" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Desde</label>
                            <input
                                id="audit-date-from"
                                type="date"
                                wire:model.live="dateFrom"
                                class="fi-input min-h-12 w-full rounded-lg border-gray-300 px-3 py-2 text-base shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                            >
                            @error('dateFrom')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="audit-date-to" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Hasta</label>
                            <input
                                id="audit-date-to"
                                type="date"
                                wire:model.live="dateTo"
                                class="fi-input min-h-12 w-full rounded-lg border-gray-300 px-3 py-2 text-base shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                            >
                            @error('dateTo')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="audit-actor" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Usuario</label>
                            <input
                                id="audit-actor"
                                type="text"
                                wire:model.live.debounce.300ms="actor"
                                placeholder="Buscar por nombre o correo"
                                class="fi-input min-h-12 w-full rounded-lg border-gray-300 px-3 py-2 text-base shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                            >
                            @error('actor')
                                <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="audit-event" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Acción</label>
                            <select
                                id="audit-event"
                                wire:model.live="event"
                                class="fi-input min-h-12 w-full rounded-lg border-gray-300 px-3 py-2 text-base shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                            >
                                <option value="">Todas</option>
                                @foreach ($events as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                            <label for="audit-subject-type" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Tipo de registro</label>
                            <select
                                id="audit-subject-type"
                                wire:model.live="subjectType"
                                class="fi-input min-h-12 w-full rounded-lg border-gray-300 px-3 py-2 text-base shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white"
                            >
                                <option value="">Todos</option>
                                @foreach ($subjectTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="fi-section @container overflow-hidden rounded-xl border p-0" aria-labelledby="audit-activities-heading">
                    <header class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-700 sm:flex-row sm:items-center">
                        <div>
                            <h3 id="audit-activities-heading" class="text-base font-semibold text-slate-950 dark:text-white">Operaciones registradas</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Actividad según los filtros aplicados.</p>
                        </div>
                        <span
                            class="inline-flex min-h-8 items-center self-start rounded-full bg-cyan-50 px-3 text-sm font-semibold tabular-nums text-cyan-800 dark:bg-cyan-400/10 dark:text-cyan-200 sm:self-auto"
                            aria-live="polite"
                        >
                            {{ $activities->total() }} {{ $activities->total() === 1 ? 'registro' : 'registros' }}
                        </span>
                    </header>

                    @if ($activities->isEmpty())
                        <div class="grid justify-items-center gap-2 px-5 py-10 text-center" role="status">
                            <span class="grid size-11 place-items-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300" aria-hidden="true">
                                <x-filament::icon icon="heroicon-o-magnifying-glass" class="size-5" />
                            </span>
                            <p class="max-w-md text-sm font-medium text-slate-800 dark:text-slate-200">
                                No hay registros de auditoría que coincidan con los filtros aplicados.
                            </p>
                            @if (filled($dateFrom) || filled($dateTo) || filled($actor) || filled($subjectType) || filled($event))
                                <button
                                    type="button"
                                    wire:click="clearFilters"
                                    class="fi-link mt-1 min-h-11 px-3 text-sm font-semibold text-cyan-800 underline underline-offset-4 dark:text-cyan-300"
                                >
                                    Quitar filtros
                                </button>
                            @endif
                        </div>
                    @else
                        <p class="px-5 pt-3 text-xs text-slate-600 dark:text-slate-400 @min-[832px]:hidden">
                            Desliza la tabla horizontalmente para ver todos los campos.
                        </p>
                        <div class="overflow-x-auto" role="region" aria-label="Tabla de operaciones" tabindex="0">
                            <table class="fi-ta w-full min-w-[52rem] text-left">
                                <caption class="sr-only">Operaciones registradas en la auditoría.</caption>
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-800/60">
                                        <th scope="col" class="fi-ta-header-cell">Fecha</th>
                                        <th scope="col" class="fi-ta-header-cell">Usuario</th>
                                        <th scope="col" class="fi-ta-header-cell">Acción</th>
                                        <th scope="col" class="fi-ta-header-cell">Registro</th>
                                        <th scope="col" class="fi-ta-header-cell">Detalle</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($activities as $activity)
                                        <tr class="fi-ta-row transition-colors hover:bg-slate-50/70 dark:hover:bg-white/5">
                                            <td class="fi-ta-cell whitespace-nowrap tabular-nums">{{ $activity->created_at->format('d/m/Y H:i:s') }}</td>
                                            <td class="fi-ta-cell">
                                                {{ $activity->causer instanceof \App\Models\User
                                                    ? "{$activity->causer->first_names} {$activity->causer->paternal_surname}"
                                                    : 'Sistema' }}
                                            </td>
                                            <td class="fi-ta-cell whitespace-nowrap">
                                                {{ \App\Services\AuditLogFormatter::actionLabel($activity->event) }}
                                            </td>
                                            <td class="fi-ta-cell whitespace-nowrap">
                                                {{ \App\Services\AuditLogFormatter::subjectTypeLabel($activity->subject_type) }}
                                            </td>
                                            <td class="fi-ta-cell">
                                                {{ \App\Services\AuditLogFormatter::detail($activity->description, $activity->event) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-200 dark:border-slate-700">
                            {{ $activities->links() }}
                        </div>
                    @endif
                </section>
            </section>

        </main>
    </div>
</x-filament-panels::page>
