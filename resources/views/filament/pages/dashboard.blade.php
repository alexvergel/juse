<x-filament-panels::page>
    <div
        x-data="{ loading: false }"
        :aria-busy="loading.toString()"
        class="relative space-y-6"
    >
        <div class="flex flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900 sm:flex-row sm:items-center sm:p-6">
            <div class="flex items-center gap-3">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-slate-950 text-white dark:bg-blue-500">
                    <x-orbit-mark class="size-8" />
                </span>
                <div>
                    <p class="font-semibold text-slate-950 dark:text-white">ORBIT · JUSE</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Empresas, clientes y gestión comercial.</p>
                </div>
            </div>

            <form
                action="{{ route('filament.cotizacion.pages.dashboard') }}"
                method="GET"
                class="flex w-full flex-col gap-2 sm:max-w-md sm:flex-row sm:items-end"
                x-on:submit="loading = true"
            >
                <div class="min-w-0 flex-1">
                    <label for="company-select" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Empresa</label>
                    <select
                        id="company-select"
                        name="empresa"
                        required
                        x-on:change="$el.form.requestSubmit()"
                        @disabled($companies->isEmpty())
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                    >
                        <option value="" @selected(! $selectedCompany)>Selecciona una empresa</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->getKey() }}" @selected($selectedCompany?->is($company))>{{ $company->legal_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button
                    type="submit"
                    @disabled($companies->isEmpty())
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-blue-500 dark:hover:bg-blue-400 dark:focus-visible:ring-offset-slate-900"
                >
                    Ver empresa
                </button>
            </form>
        </div>

        @if ($showUnavailableCompany)
            <div role="alert" class="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-100">
                No encontramos una empresa disponible para esta selección. Elige otra empresa de la lista.
            </div>
        @elseif (! $selectedCompany)
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-8 text-center dark:border-white/10 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Aún no tienes una empresa disponible</h2>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-600 dark:text-slate-300">
                    Solicita acceso a una empresa para ver sus clientes, productos y operaciones.
                </p>
                @if ($canViewMasterProducts)
                    <a href="{{ $masterProductsUrl }}" x-on:click="loading = true" class="mt-5 inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 transition hover:border-blue-400 hover:text-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:border-slate-600 dark:text-slate-100 dark:hover:border-blue-400 dark:hover:text-blue-200">
                        Abrir productos maestros
                    </a>
                @endif
            </div>
        @else
            @if ($sections !== [])
                <nav aria-label="Secciones de Cotización" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white px-2 dark:border-white/10 dark:bg-slate-900">
                    <div class="flex min-w-max items-center gap-1">
                        @foreach ($sections as $section)
                            <a
                                href="{{ $section['url'] }}"
                                x-on:click="loading = true"
                                class="inline-flex min-h-12 items-center rounded-xl px-4 text-sm font-semibold text-slate-600 transition hover:bg-blue-50 hover:text-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:text-slate-300 dark:hover:bg-blue-400/10 dark:hover:text-blue-200"
                            >
                                {{ $section['label'] }}
                            </a>
                        @endforeach
                    </div>
                </nav>
            @else
                <div role="status" class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300">
                    No tienes permisos asignados para trabajar con esta empresa. Solicita acceso al administrador del sistema.
                </div>
            @endif

            <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight text-slate-950 dark:text-white">{{ $selectedCompany->legal_name }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Resumen de clientes, catálogo y actividad comercial.</p>
                </div>
                @if ($createValuationUrl)
                    <a
                        href="{{ $createValuationUrl }}"
                        x-on:click="loading = true"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 dark:bg-blue-500 dark:hover:bg-blue-400 dark:focus-visible:ring-offset-slate-950"
                    >
                        <x-filament::icon icon="heroicon-o-plus" class="size-4" />
                        Nueva valorización
                    </a>
                @endif
            </section>

            <dl class="grid grid-cols-2 divide-x divide-y divide-slate-200 border-y border-slate-200 dark:divide-white/10 dark:border-white/10 md:grid-cols-4 md:divide-y-0">
                @if ($canViewClients)
                    <div class="px-4 py-4 first:pl-0">
                        <dt class="text-sm text-slate-600 dark:text-slate-300">Clientes</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-950 dark:text-white">{{ number_format($clientCount) }}</dd>
                    </div>
                @endif
                @if ($canViewProducts)
                    <div class="px-4 py-4">
                        <dt class="text-sm text-slate-600 dark:text-slate-300">Productos activos</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-950 dark:text-white">{{ number_format($productCount) }}</dd>
                    </div>
                @endif
                @if ($canViewValuations)
                    <div class="px-4 py-4">
                        <dt class="text-sm text-slate-600 dark:text-slate-300">Valorizaciones</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-950 dark:text-white">{{ number_format($valuationCount) }}</dd>
                    </div>
                    <div class="px-4 py-4 last:pr-0">
                        <dt class="text-sm text-slate-600 dark:text-slate-300">Cotizaciones</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-slate-950 dark:text-white">{{ number_format($quotationCount) }}</dd>
                    </div>
                @endif
            </dl>

            <div class="grid gap-5 xl:grid-cols-2">
                @if ($canViewClients)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="text-base font-semibold text-slate-950 dark:text-white">Clientes recientes</h3>
                            <a href="{{ \App\Filament\Resources\CompanyClients\CompanyClientResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="text-sm font-semibold text-blue-700 underline-offset-4 hover:underline dark:text-blue-300">Ver clientes</a>
                        </div>
                        <div class="mt-4 divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($recentClients as $client)
                                <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $client->masterClient?->legal_name ?? 'Cliente sin nombre' }}</p>
                                    <span class="shrink-0 text-xs text-slate-500 dark:text-slate-400">{{ $client->masterClient?->tax_id ?? 'Sin documento' }}</span>
                                </div>
                            @empty
                                <p class="py-4 text-sm text-slate-600 dark:text-slate-300">Esta empresa todavía no tiene clientes vinculados.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if ($canViewProducts)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="text-base font-semibold text-slate-950 dark:text-white">Productos de la empresa</h3>
                            <a href="{{ \App\Filament\Resources\CompanyProducts\CompanyProductResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="text-sm font-semibold text-blue-700 underline-offset-4 hover:underline dark:text-blue-300">Ver catálogo</a>
                        </div>
                        <div class="mt-4 divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($recentProducts as $product)
                                <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $product->masterProduct->description }}</p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $product->masterProduct->code }}</p>
                                    </div>
                                    @if ($product->masterProduct->spare_parts_count > 0)
                                        <span class="shrink-0 rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-800 dark:bg-sky-400/10 dark:text-sky-200">
                                            {{ number_format($product->masterProduct->spare_parts_count) }} repuestos
                                        </span>
                                    @endif
                                </div>
                            @empty
                                <p class="py-4 text-sm text-slate-600 dark:text-slate-300">Esta empresa todavía no tiene productos activos en su catálogo.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if ($canViewValuations)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="text-base font-semibold text-slate-950 dark:text-white">Valorizaciones recientes</h3>
                            <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="text-sm font-semibold text-blue-700 underline-offset-4 hover:underline dark:text-blue-300">Ver historial</a>
                        </div>
                        <div class="mt-4 divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($recentValuations as $valuation)
                                <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('view', ['record' => $valuation, 'empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $valuation->client_name }}</span>
                                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">{{ $valuation->valued_at?->format('d/m/Y') }}</span>
                                    </span>
                                    <span class="shrink-0 text-sm font-semibold tabular-nums text-slate-800 dark:text-slate-100">S/ {{ number_format((float) $valuation->total_pen, 2) }}</span>
                                </a>
                            @empty
                                <p class="py-4 text-sm text-slate-600 dark:text-slate-300">Aún no hay valorizaciones registradas para esta empresa.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if ($canViewValuations)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="text-base font-semibold text-slate-950 dark:text-white">Cotizaciones recientes</h3>
                            <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="text-sm font-semibold text-blue-700 underline-offset-4 hover:underline dark:text-blue-300">Ver cotizaciones</a>
                        </div>
                        <div class="mt-4 divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($recentQuotations as $quotation)
                                <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('view', ['record' => $quotation, 'empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $quotation->quotation_number }}</span>
                                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">{{ $quotation->valuation?->client_name }} · {{ $quotation->issued_at?->format('d/m/Y') }}</span>
                                    </span>
                                    <span class="shrink-0 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $quotation->currency }}</span>
                                </a>
                            @empty
                                <p class="py-4 text-sm text-slate-600 dark:text-slate-300">Aún no hay cotizaciones emitidas para esta empresa.</p>
                            @endforelse
                        </div>
                    </section>
                @endif
            </div>
        @endif

        <div
            x-cloak
            x-show="loading"
            class="absolute inset-0 z-30 rounded-2xl border border-slate-200 bg-slate-50/95 p-5 dark:border-white/10 dark:bg-slate-950/95 sm:p-7"
            role="status"
            aria-live="polite"
        >
            <span class="sr-only">Cargando la empresa seleccionada.</span>
            <div class="grid gap-5">
                <div class="h-16 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                <div class="h-12 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                <div class="grid gap-5 md:grid-cols-2">
                    <div class="h-40 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                    <div class="h-40 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
