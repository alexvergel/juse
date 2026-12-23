<x-filament-panels::page>
    <div
        x-data="{
            get hasChanges() {
                return Object.entries(this.$wire.originalSettings).some(([key, value]) =>
                    key === 'quotation_layout' || value == null || this.$wire.data[key] == null || this.$wire.data[key] === ''
                        ? String(this.$wire.data[key] ?? '') !== String(value ?? '')
                        : Number(this.$wire.data[key]) !== Number(value)
                )
            },
            activeSection: $wire.entangle('activeSection'),
            init() {
                const availableSections = ['cotizacion', 'api-peru', 'backups', 'auditoria'];
                const url = new URL(window.location.href);
                const hashSection = url.hash.slice(1);
                const querySection = url.searchParams.get('section');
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
                    x-on:click="selectSection('api-peru')"
                    x-bind:aria-pressed="(activeSection === 'api-peru').toString()"
                    x-bind:class="activeSection === 'api-peru'
                        ? 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300'
                        : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-white/5'"
                    aria-controls="settings-section-api-peru"
                    class="inline-flex min-h-11 w-full min-w-0 items-center rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                >
                    API Perú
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
                    Copias de seguridad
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

                <section class="fi-section rounded-xl border p-5" aria-label="Parámetros de cotización">
                    <p class="ja-notice">La configuración es global. La distribución, el IGV y el bloqueo se sincronizarán con {{ $companyCount }} empresas. Las cotizaciones emitidas conservan sus valores.</p>
                    <p x-cloak x-show="hasChanges" role="status">Cambios sin guardar</p>
                    {{ $this->form }}
                    <details class="ja-details" @if ($review) open @endif>
                        <summary>Vista previa del PDF · {{ $data['quotation_layout'] ?? 'Estándar' }}</summary>
                        <div class="ja-paper {{ ($data['quotation_layout'] ?? '') === 'Compacta' ? 'is-compact' : '' }}">
                            <b>Cotización · Ejemplo</b><div>Producto <span>Cantidad</span></div>
                            <div>Producto de ejemplo <span>2</span></div><div>Repuesto <span>1</span></div>
                        </div>
                    </details>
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
            </section>

            <section
                id="settings-section-api-peru"
                x-show="activeSection === 'api-peru'"
                @if ($this->activeSection !== 'api-peru') x-cloak @endif
                aria-labelledby="settings-heading-api-peru"
                class="space-y-4"
            >
                <header class="fi-section flex items-start gap-3 rounded-xl border p-5">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-globe-alt" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="settings-heading-api-peru" class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">API Perú</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Consulta el tipo de cambio o abre el portal de tu cuenta.
                        </p>
                    </div>
                </header>

                <section class="fi-section rounded-xl border p-5">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-950 dark:text-white">Consultar tipo de cambio</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Se solicita tu contraseña antes de consumir la API. El valor de venta se carga en Cotización; guárdalo para aplicarlo.
                        </p>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Contraseña de administrador</span>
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

                            <div class="flex justify-end sm:col-span-2">
                                <button
                                    type="button"
                                    wire:click="lookupExchangeRate"
                                    wire:loading.attr="disabled"
                                    wire:target="lookupExchangeRate"
                                    class="fi-btn fi-btn-color-primary inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold sm:w-auto"
                                >
                                    <span wire:loading.remove wire:target="lookupExchangeRate">Consultar tipo de cambio</span>
                                    <span wire:loading wire:target="lookupExchangeRate">Consultando…</span>
                                </button>
                            </div>
                        </div>

                        @if ($exchangeRateError)
                            <p class="mt-3 text-sm text-danger-600 dark:text-danger-400" role="alert">{{ $exchangeRateError }}</p>
                        @endif
                    </div>

                    <div class="mt-6 grid gap-3 border-t border-slate-200 pt-5 dark:border-white/10">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-950 dark:text-white">Cuenta de API Perú</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                Revisa tu plan y consumo en el portal oficial. JUNOVA no solicita ni muestra tu clave de API.
                            </p>
                        </div>
                        <a
                            href="https://apiperu.pe/login"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="fi-btn fi-btn-color-primary inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold sm:w-fit"
                        >
                            Abrir panel API Perú
                        </a>
                    </div>
                </section>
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

                <section class="fi-section rounded-xl border p-5">
                    <a
                        href="{{ route('filament.administracion.pages.backups') }}"
                        class="fi-btn fi-btn-color-primary inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold sm:w-auto"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" />
                        <span>Gestionar copias de seguridad</span>
                    </a>
                </section>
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
