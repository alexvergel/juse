<x-filament-panels::page>
    <div class="cz-reports space-y-6">
        <nav aria-label="Secciones de reportes" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3 dark:border-white/10">
            <a
                href="{{ route('filament.cotizacion.pages.reportes', $companyParameters) }}"
                wire:navigate
                class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-semibold transition {{ $activeTab === 'resumen' ? 'bg-blue-700 text-white dark:bg-blue-500' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5' }}"
            >
                Resumen
            </a>
            <a
                href="{{ route('filament.cotizacion.pages.reportes', [...$companyParameters, 'tab' => 'actividad']) }}"
                wire:navigate
                class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-semibold transition {{ $activeTab === 'actividad' ? 'bg-blue-700 text-white dark:bg-blue-500' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5' }}"
            >
                Clientes y productos
            </a>
            <a
                href="{{ route('filament.cotizacion.pages.reportes', [...$companyParameters, 'tab' => 'desbloqueos']) }}"
                wire:navigate
                class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 text-sm font-semibold transition {{ $activeTab === 'desbloqueos' ? 'bg-blue-700 text-white dark:bg-blue-500' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5' }}"
            >
                Desbloqueos
                @if ($totalUnlocksCount > 0)
                    <span class="rounded-full px-2 py-0.5 text-xs tabular-nums {{ $activeTab === 'desbloqueos' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800 dark:bg-amber-400/20 dark:text-amber-200' }}">
                        {{ number_format($totalUnlocksCount) }}
                    </span>
                @endif
            </a>
        </nav>

        @if ($activeTab === 'actividad')
            <div class="grid gap-5 xl:grid-cols-3">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Estado de cotizaciones</h2>
                    <ul class="mt-4 divide-y divide-slate-100 text-sm dark:divide-white/10">
                        @foreach ($statusBreakdown as $item)
                            <li class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                                <span class="text-slate-700 dark:text-slate-200">{{ $item['label'] }}</span>
                                <span class="font-semibold tabular-nums text-slate-950 dark:text-white">{{ number_format($item['count']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Principales clientes</h2>
                    <ul class="mt-4 divide-y divide-slate-100 text-sm dark:divide-white/10">
                        @forelse ($topClients as $clientRow)
                            <li class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900 dark:text-white">{{ $clientRow->client_name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ number_format($clientRow->valuations_count) }} valorizaciones</p>
                                </div>
                                <span class="shrink-0 font-semibold tabular-nums text-slate-950 dark:text-white">S/ {{ number_format((float) $clientRow->total_pen, 2) }}</span>
                            </li>
                        @empty
                            <li class="py-4 text-slate-600 dark:text-slate-300">No hay valorizaciones registradas.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Productos más valorizados</h2>
                    <ul class="mt-4 divide-y divide-slate-100 text-sm dark:divide-white/10">
                        @forelse ($topProducts as $productRow)
                            <li class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900 dark:text-white">{{ $productRow->product_description }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $productRow->product_code }} · Cant. {{ rtrim(rtrim(number_format((float) $productRow->total_quantity, 4, '.', ''), '0'), '.') ?: '0' }}</p>
                                </div>
                                <span class="shrink-0 font-semibold tabular-nums text-slate-950 dark:text-white">S/ {{ number_format((float) $productRow->total_pen, 2) }}</span>
                            </li>
                        @empty
                            <li class="py-4 text-slate-600 dark:text-slate-300">No hay productos valorizados.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        @elseif ($activeTab === 'desbloqueos')
            @if ($pendingUnlockRequests->isNotEmpty())
                <section class="rounded-2xl border border-amber-300 bg-amber-50/70 p-5 dark:border-amber-400/30 dark:bg-amber-400/10">
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Solicitudes de desbloqueo pendientes</h2>
                    <div class="mt-4 divide-y divide-amber-200/70 dark:divide-white/10">
                        @foreach ($pendingUnlockRequests as $unlockRequest)
                            <div class="flex flex-col justify-between gap-3 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center">
                                <div class="min-w-0 text-sm">
                                    <p class="font-semibold text-slate-900 dark:text-white">
                                        {{ $unlockRequest->requester?->name }} · {{ $unlockRequest->companyProduct?->masterProduct?->description }}
                                    </p>
                                    <p class="text-xs text-slate-600 dark:text-slate-300">
                                        {{ $unlockRequest->companyClient?->masterClient?->legal_name }} · {{ $unlockRequest->company?->legal_name }}
                                    </p>
                                    <p class="mt-1 text-slate-700 dark:text-slate-200">{{ $unlockRequest->reason }}</p>
                                </div>
                                @if ($canAuthorizeUnlocks)
                                    <div class="flex shrink-0 items-center gap-2">
                                        <a
                                            href="{{ route('cotizacion.unlock-requests.approve', $unlockRequest) }}"
                                            class="inline-flex min-h-9 items-center rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                        >
                                            Autorizar
                                        </a>
                                        <form method="POST" action="{{ route('cotizacion.unlock-requests.reject', $unlockRequest) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                                Rechazar
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
            <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900">
                <form method="GET" action="{{ route('filament.cotizacion.pages.reportes') }}" class="grid gap-3 md:grid-cols-3 xl:grid-cols-6">
                    <input type="hidden" name="tab" value="desbloqueos" />
                    <div>
                        <label for="unlock-company" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Empresa</label>
                        <select id="unlock-company" name="empresa" class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">Todas</option>
                            @foreach ($accessibleCompanies as $company)
                                <option value="{{ $company->id }}" @selected((int) $filters['empresa'] === $company->id)>{{ $company->legal_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="unlock-employee" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Empleado</label>
                        <select id="unlock-employee" name="empleado" class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">Todos</option>
                            @foreach ($unlockEmployees as $employee)
                                <option value="{{ $employee->id }}" @selected((int) $filters['empleado'] === $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="unlock-client" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Cliente o RUC</label>
                        <input id="unlock-client" type="text" name="cliente" value="{{ $filters['cliente'] }}" placeholder="Buscar cliente..." class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                    </div>
                    <div>
                        <label for="unlock-product" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Producto o código</label>
                        <input id="unlock-product" type="text" name="producto" value="{{ $filters['producto'] }}" placeholder="Buscar producto..." class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                    </div>
                    <div>
                        <label for="unlock-from" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Desde</label>
                        <input id="unlock-from" type="date" name="desde" value="{{ $filters['desde'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="min-w-0 flex-1">
                            <label for="unlock-until" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Hasta</label>
                            <input id="unlock-until" type="date" name="hasta" value="{{ $filters['hasta'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                        </div>
                        <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 dark:bg-blue-500 dark:hover:bg-blue-400">
                            Filtrar
                        </button>
                    </div>
                </form>

                <div class="mt-6 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-white/10">
                        <thead>
                            <tr class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                <th class="py-3 pr-4">Fecha</th>
                                <th class="py-3 pr-4">Empleado</th>
                                <th class="py-3 pr-4">Cliente</th>
                                <th class="py-3 pr-4">Producto</th>
                                <th class="py-3 pr-4">Motivo</th>
                                <th class="py-3">Valorización</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse ($unlocks as $unlock)
                                <tr class="align-top">
                                    <td class="whitespace-nowrap py-3 pr-4 tabular-nums text-slate-700 dark:text-slate-200">
                                        {{ $unlock->unlocked_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3 pr-4 font-medium text-slate-900 dark:text-white">
                                        {{ $unlock->user?->name ?? '—' }}
                                    </td>
                                    <td class="py-3 pr-4 text-slate-700 dark:text-slate-200">
                                        <p class="font-medium">{{ $unlock->companyClient?->masterClient?->legal_name ?? '—' }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $unlock->company?->legal_name }}</p>
                                    </td>
                                    <td class="py-3 pr-4 text-slate-700 dark:text-slate-200">
                                        <p class="font-medium">{{ $unlock->companyProduct?->masterProduct?->description ?? '—' }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $unlock->companyProduct?->company_code ?: $unlock->companyProduct?->masterProduct?->code }}</p>
                                    </td>
                                    <td class="max-w-md py-3 pr-4 text-slate-700 dark:text-slate-200">
                                        {{ $unlock->reason }}
                                    </td>
                                    <td class="whitespace-nowrap py-3">
                                        @if ($unlock->valuation)
                                            <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('view', ['record' => $unlock->valuation]) }}" wire:navigate class="font-semibold text-blue-700 hover:underline dark:text-blue-300">
                                                V-{{ str_pad((string) $unlock->valuation->id, 4, '0', STR_PAD_LEFT) }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                        @if ($unlock->previousValuation)
                                            <span class="block text-xs text-slate-500 dark:text-slate-400">
                                                Anterior:
                                                <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('view', ['record' => $unlock->previousValuation]) }}" wire:navigate class="hover:underline">
                                                    V-{{ str_pad((string) $unlock->previousValuation->id, 4, '0', STR_PAD_LEFT) }}
                                                </a>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-600 dark:text-slate-300">
                                        No hay desbloqueos forzados registrados para los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <div class="cz-kpis">
                <article class="cz-kpi">
                    <span class="cz-kpi__icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-calculator" class="size-5" />
                    </span>
                    <div class="cz-kpi__body">
                        <p class="cz-kpi__label">Valorizaciones del mes</p>
                        <p class="cz-kpi__value">{{ number_format($valuationCount) }}</p>
                        <p class="cz-kpi__hint">Operaciones registradas</p>
                    </div>
                </article>
                <article class="cz-kpi cz-kpi--accent">
                    <span class="cz-kpi__icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-banknotes" class="size-5" />
                    </span>
                    <div class="cz-kpi__body">
                        <p class="cz-kpi__label">Valorizado en soles</p>
                        <p class="cz-kpi__value">S/ {{ number_format((float) $valuationTotalPen, 2) }}</p>
                        <p class="cz-kpi__hint">Total de las valorizaciones del mes</p>
                    </div>
                </article>
                <article class="cz-kpi">
                    <span class="cz-kpi__icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-document-text" class="size-5" />
                    </span>
                    <div class="cz-kpi__body">
                        <p class="cz-kpi__label">Cotizaciones del mes</p>
                        <p class="cz-kpi__value">{{ number_format($quotationCount) }}</p>
                        <p class="cz-kpi__hint">Documentos emitidos</p>
                    </div>
                </article>
                <a href="{{ route('filament.cotizacion.pages.reportes', [...$companyParameters, 'tab' => 'desbloqueos']) }}" wire:navigate class="cz-kpi">
                    <span class="cz-kpi__icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-lock-open" class="size-5" />
                    </span>
                    <div class="cz-kpi__body">
                        <p class="cz-kpi__label">Desbloqueos del mes</p>
                        <p class="cz-kpi__value">{{ number_format($monthlyUnlocksCount) }}</p>
                        <p class="cz-kpi__hint">Ver historial y motivos</p>
                    </div>
                </a>
            </div>

            <div class="cz-panels">
                <section class="cz-panel">
                    <header class="cz-panel__head">
                        <div>
                            <h2 class="cz-panel__title">Valorizaciones recientes</h2>
                            <p class="cz-panel__sub">Historial visible para tus empresas.</p>
                        </div>
                        <a href="{{ $valuationListUrl }}" wire:navigate class="cz-link">Ver todas</a>
                    </header>

                    <div class="cz-list">
                        @forelse ($recentValuations as $valuation)
                            <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('view', [...$companyParameters, 'record' => $valuation]) }}" wire:navigate class="cz-list__row">
                                <div class="cz-list__main">
                                    <p class="cz-list__title">{{ $valuation->client_name }}</p>
                                    <p class="cz-list__meta">{{ $valuation->company->legal_name }} · {{ $valuation->valued_at->format('d/m/Y') }}</p>
                                </div>
                                <p class="cz-list__amount">S/ {{ number_format((float) $valuation->total_pen, 2) }}</p>
                            </a>
                        @empty
                            <p class="cz-list__empty">Aún no hay valorizaciones registradas.</p>
                        @endforelse
                    </div>
                </section>

                <section class="cz-panel">
                    <header class="cz-panel__head">
                        <div>
                            <h2 class="cz-panel__title">Cotizaciones recientes</h2>
                            <p class="cz-panel__sub">Documentos emitidos desde las valorizaciones.</p>
                        </div>
                        <a href="{{ $quotationListUrl }}" wire:navigate class="cz-link">Ver todas</a>
                    </header>

                    <div class="cz-list">
                        @forelse ($recentQuotations as $quotation)
                            <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('view', [...$companyParameters, 'record' => $quotation]) }}" wire:navigate class="cz-list__row">
                                <div class="cz-list__main">
                                    <p class="cz-list__title">{{ $quotation->quotation_number }}</p>
                                    <p class="cz-list__meta">{{ $quotation->valuation->client_name }} · {{ $quotation->issued_at->format('d/m/Y') }}</p>
                                </div>
                                <span class="cz-list__badge cz-list__badge--{{ strtolower($quotation->currency) }}">{{ $quotation->currency }}</span>
                            </a>
                        @empty
                            <p class="cz-list__empty">Aún no hay cotizaciones emitidas.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
