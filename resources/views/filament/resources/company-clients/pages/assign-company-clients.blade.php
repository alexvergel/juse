<x-filament-panels::page>
    <div class="space-y-5">
        @if ($companies->isEmpty())
            <p role="status" class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-700 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200">
                No tienes empresas activas con permiso para asignarles clientes.
            </p>
        @else
            <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="companyId" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Empresa</label>
                        <select
                            id="companyId"
                            wire:model.live="companyId"
                            aria-invalid="{{ $errors->has('companyId') ? 'true' : 'false' }}"
                            aria-describedby="companyId-error"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-950 shadow-sm outline-none focus:border-cyan-700 focus:ring-2 focus:ring-cyan-700/20 dark:border-white/15 dark:bg-slate-950 dark:text-white"
                        >
                            <option value="">Selecciona una empresa</option>
                            @foreach ($companies as $companyOption)
                                <option value="{{ $companyOption->getKey() }}">{{ $companyOption->legal_name }}</option>
                            @endforeach
                        </select>
                        @error('companyId')
                            <p id="companyId-error" role="alert" class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="clientSearch" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Buscar clientes disponibles</label>
                        <input
                            id="clientSearch"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Razón social o RUC"
                            aria-label="Buscar clientes por razón social o RUC"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-950 shadow-sm outline-none placeholder:text-slate-500 focus:border-cyan-700 focus:ring-2 focus:ring-cyan-700/20 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-400"
                        >
                    </div>
                </div>

                @if ($company instanceof \App\Models\Company)
                    <div class="flex flex-col justify-between gap-2 border-y border-slate-200 py-4 dark:border-white/10 sm:flex-row sm:items-center">
                        <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">
                            <span class="font-medium text-slate-800 dark:text-slate-100">Clientes asignados a {{ $company->legal_name }}:</span>
                            {{ number_format($assignedClientsCount, 0, ',', '.') }}
                        </p>
                        @if ($assignedClientsUrl)
                            <a
                                href="{{ $assignedClientsUrl }}"
                                class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5"
                            >
                                Ver clientes asignados
                            </a>
                        @endif
                    </div>

                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-base font-semibold text-slate-950 dark:text-white">Clientes por asignar</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                {{ number_format($matchingClientCount, 0, ',', '.') }} disponibles para {{ $company->legal_name }}.
                            </p>
                        </div>
                        <p class="text-sm font-medium text-slate-700 dark:text-slate-200" aria-live="polite">
                            {{ count($selectedClientIds) }} seleccionados
                        </p>
                    </div>

                    @if ($clients->isEmpty())
                        <p role="status" class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-4 text-sm leading-6 text-slate-600 dark:border-white/10 dark:bg-slate-950 dark:text-slate-300">
                            @if (filled($search))
                                No hay clientes disponibles que coincidan con la búsqueda.
                            @else
                                No hay clientes pendientes de asignar. Registra un cliente o elige otra empresa.
                            @endif
                        </p>
                    @else
                        <ul class="divide-y divide-slate-200 border-y border-slate-200 dark:divide-white/10 dark:border-white/10">
                            @foreach ($clients as $client)
                                <li wire:key="assign-client-{{ $client->getKey() }}" class="flex items-start gap-3 py-3">
                                    <input
                                        id="client-{{ $client->getKey() }}"
                                        type="checkbox"
                                        value="{{ $client->getKey() }}"
                                        wire:model.live="selectedClientIds"
                                        class="mt-1 size-4 rounded border-slate-300 text-cyan-700 focus:ring-cyan-700 dark:border-white/20 dark:bg-slate-950"
                                    >
                                    <label for="client-{{ $client->getKey() }}" class="min-w-0 flex-1 cursor-pointer">
                                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="font-medium text-slate-950 dark:text-white">{{ $client->legal_name }}</span>
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                                {{ $client->client_code }}
                                            </span>
                                        </span>
                                        <span class="mt-1 block text-sm text-slate-600 dark:text-slate-300">
                                            {{ filled($client->tax_id) ? 'RUC '.$client->tax_id : 'RUC no registrado' }}
                                        </span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>

                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <nav class="flex items-center gap-3" aria-label="Páginas de clientes disponibles">
                                <button
                                    type="button"
                                    wire:click="previousClientPage"
                                    @disabled($clientPage <= 1)
                                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5"
                                >
                                    Anterior
                                </button>
                                <span class="text-sm text-slate-600 dark:text-slate-300">
                                    Página {{ $clientPage }} de {{ $lastClientPage }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="nextClientPage"
                                    @disabled($clientPage >= $lastClientPage)
                                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5"
                                >
                                    Siguiente
                                </button>
                            </nav>

                            <button
                                type="button"
                                wire:click="confirmAssignment"
                                wire:loading.attr="disabled"
                                wire:target="confirmAssignment"
                                @disabled($selectedClientIds === [])
                                class="inline-flex items-center justify-center rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:bg-slate-400 dark:disabled:bg-slate-700"
                            >
                                <span wire:loading.remove wire:target="confirmAssignment">Asignar clientes seleccionados</span>
                                <span wire:loading wire:target="confirmAssignment">Asignando…</span>
                            </button>
                        </div>

                        @error('selectedClientIds')
                            <p role="alert" class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    @endif
                @endif
            </section>

            <p class="rounded-lg border border-cyan-200 bg-cyan-50 px-4 py-3 text-sm leading-6 text-cyan-950 dark:border-cyan-300/20 dark:bg-cyan-300/10 dark:text-cyan-100">
                La asignación vincula los clientes a la empresa y no modifica sus datos generales.
            </p>
        @endif
    </div>
</x-filament-panels::page>
