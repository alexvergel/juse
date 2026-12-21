<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="fi-section rounded-xl border p-5">
                <div class="mb-5">
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Cotización</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Define los valores generales que se aplican al crear una valorización.
                    </p>
                </div>
                {{ $this->form }}
            </section>

            <section class="fi-section rounded-xl border p-5" aria-labelledby="api-peru-heading">
                <div class="mb-5">
                    <h2 id="api-peru-heading" class="text-base font-semibold text-slate-950 dark:text-white">API Perú</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Consulta el tipo de cambio o abre el portal de tu cuenta.
                    </p>
                </div>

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

                        <div class="sm:col-span-2 flex justify-end">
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
        </div>

        <section class="fi-section rounded-xl border p-5" aria-labelledby="backups-heading">
            <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 id="backups-heading" class="text-base font-semibold text-slate-950 dark:text-white">Copias de seguridad</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Crea y descarga copias de seguridad de la base de datos.
                    </p>
                </div>
                <a
                    href="{{ route('filament.administracion.pages.backups') }}"
                    class="fi-btn fi-btn-color-primary inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold"
                >
                    <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" />
                    <span>Gestionar copias de seguridad</span>
                </a>
            </div>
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
