<x-filament-panels::page>
    <div
        x-data="{ loading: false }"
        :aria-busy="loading.toString()"
        class="cz-reports relative"
    >
        <div class="cz-panel cz-resumen-head">
            <div>
                <h2 class="cz-panel__title">
                    @if ($selectedCompany)
                        Hola, {{ $userFirstName }} · {{ $selectedCompany->legal_name }}
                    @else
                        Hola, {{ $userFirstName }}
                    @endif
                </h2>
                <p class="cz-panel__sub">Resumen comercial del mes y pendientes de atención.</p>
            </div>

            <form
                action="{{ route('filament.cotizacion.pages.resumen') }}"
                method="GET"
                class="cz-resumen-company"
                x-on:submit="loading = true"
            >
                <label for="company-select" class="sr-only">Empresa</label>
                <select
                    id="company-select"
                    name="empresa"
                    required
                    x-on:change="$el.form.requestSubmit()"
                    @disabled($companies->isEmpty())
                    class="cz-input"
                >
                    <option value="" @selected(! $selectedCompany)>Selecciona una empresa</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->getKey() }}" @selected($selectedCompany?->is($company))>{{ $company->legal_name }}</option>
                    @endforeach
                </select>
                <button
                    type="submit"
                    @disabled($companies->isEmpty())
                    class="cz-btn cz-btn--primary"
                >
                    Cambiar
                </button>
            </form>
        </div>

        @if ($showUnavailableCompany)
            <div role="alert" class="cz-totals__alert">
                No encontramos una empresa disponible para esta selección. Elige otra empresa de la lista.
            </div>
        @elseif (! $selectedCompany)
            <div class="cz-panel cz-empty-panel">
                <h2 class="cz-panel__title">Aún no tienes una empresa disponible</h2>
                <p class="cz-panel__sub">
                    Solicita acceso a una empresa para ver sus clientes, productos y operaciones.
                </p>
                @if ($canViewMasterProducts)
                    <a href="{{ $masterProductsUrl }}" x-on:click="loading = true" class="cz-btn cz-btn--ghost mt-4">
                        Abrir productos maestros
                    </a>
                @endif
            </div>
        @else
            @if (! $canViewClients && ! $canViewProducts && ! $canViewValuations)
                <div role="status" class="cz-panel cz-empty-panel">
                    <p class="cz-panel__sub">No tienes permisos asignados para trabajar con esta empresa. Solicita acceso al administrador del sistema.</p>
                </div>
            @endif

            @if ($canViewValuations)
                <div class="cz-kpis">
                    <article class="cz-kpi cz-kpi--accent">
                        <span class="cz-kpi__icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-o-calculator" class="size-5" />
                        </span>
                        <div class="cz-kpi__body">
                            <p class="cz-kpi__label">Valorizado este mes</p>
                            <p class="cz-kpi__value">S/ {{ number_format($monthlyValuedPen, 2) }}</p>
                            <p class="cz-kpi__hint">{{ number_format($valuationCount) }} valorizaciones en total</p>
                        </div>
                    </article>
                    <article class="cz-kpi">
                        <span class="cz-kpi__icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-o-document-text" class="size-5" />
                        </span>
                        <div class="cz-kpi__body">
                            <p class="cz-kpi__label">Cotizado este mes</p>
                            <p class="cz-kpi__value">S/ {{ number_format($monthlyQuotedPen, 2) }}</p>
                            <p class="cz-kpi__hint">{{ number_format($quotationCount) }} cotizaciones en total</p>
                        </div>
                    </article>
                    <article class="cz-kpi">
                        <span class="cz-kpi__icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-o-check-badge" class="size-5" />
                        </span>
                        <div class="cz-kpi__body">
                            <p class="cz-kpi__label">Aprobado este mes</p>
                            <p class="cz-kpi__value">S/ {{ number_format($monthlyApprovedPen, 2) }}</p>
                            <p class="cz-kpi__hint">Cotizaciones aprobadas del periodo</p>
                        </div>
                    </article>
                </div>

                <div class="cz-panels">
                    <section class="cz-panel">
                        <header class="cz-panel__head">
                            <div>
                                <h3 class="cz-panel__title">Pendientes de atención</h3>
                                <p class="cz-panel__sub">Operaciones que requieren seguimiento.</p>
                            </div>
                        </header>
                        <div class="cz-list">
                            <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('index', ['empresa' => $selectedCompany->getKey(), 'tab' => 'sin_cotizar']) }}" x-on:click="loading = true" class="cz-list__row">
                                <span class="cz-list__title">Valorizaciones sin cotizar</span>
                                <span class="cz-list__amount">{{ number_format($pendingUncotizedCount) }}</span>
                            </a>
                            <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="cz-list__row">
                                <span class="cz-list__title">Cotizaciones próximas a vencer (3 días)</span>
                                <span class="cz-list__amount">{{ number_format($expiringSoonCount) }}</span>
                            </a>
                            <div class="cz-list__row">
                                <span class="cz-list__title">Borradores sin terminar</span>
                                <span class="cz-list__amount">{{ number_format($draftCount) }}</span>
                            </div>
                            <a href="{{ route('filament.cotizacion.pages.reportes', ['empresa' => $selectedCompany->getKey(), 'tab' => 'desbloqueos']) }}" x-on:click="loading = true" class="cz-list__row">
                                <span class="cz-list__title">Solicitudes de desbloqueo pendientes</span>
                                <span class="cz-list__amount">{{ number_format($pendingUnlockRequestsCount) }}</span>
                            </a>
                        </div>
                    </section>

                    <section class="cz-panel">
                        <header class="cz-panel__head">
                            <div>
                                <h3 class="cz-panel__title">Mis borradores</h3>
                                <p class="cz-panel__sub">Retoma una valorización sin terminar.</p>
                            </div>
                            @if ($createValuationUrl)
                                <a href="{{ $createValuationUrl }}" x-on:click="loading = true" class="cz-link">Nueva valorización</a>
                            @endif
                        </header>
                        <div class="cz-list">
                            @forelse ($myDrafts as $draft)
                                <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('create', ['borrador' => $draft->id]) }}" x-on:click="loading = true" class="cz-list__row">
                                    <div class="cz-list__main">
                                        <p class="cz-list__title">Borrador #{{ $draft->revision }}</p>
                                        <p class="cz-list__meta">Actualizado {{ $draft->updated_at->format('d/m/Y H:i') }}</p>
                                    </div>
                                    <span class="cz-link">Retomar</span>
                                </a>
                            @empty
                                <p class="cz-list__empty">No tienes borradores pendientes en esta empresa.</p>
                            @endforelse
                        </div>
                    </section>
                </div>

                <div class="cz-panels">
                    <section class="cz-panel">
                        <header class="cz-panel__head">
                            <div>
                                <h3 class="cz-panel__title">Valorizaciones recientes</h3>
                                <p class="cz-panel__sub">Últimos registros de la empresa.</p>
                            </div>
                            <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="cz-link">Ver todas</a>
                        </header>
                        <div class="cz-list">
                            @forelse ($recentValuations as $valuation)
                                <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('view', ['record' => $valuation, 'empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="cz-list__row">
                                    <div class="cz-list__main">
                                        <p class="cz-list__title">{{ $valuation->client_name }}</p>
                                        <p class="cz-list__meta">V-{{ str_pad((string) $valuation->id, 4, '0', STR_PAD_LEFT) }} · {{ $valuation->valued_at?->format('d/m/Y') }}</p>
                                    </div>
                                    <p class="cz-list__amount">S/ {{ number_format((float) $valuation->total_pen, 2) }}</p>
                                </a>
                            @empty
                                <p class="cz-list__empty">Aún no hay valorizaciones registradas para esta empresa.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="cz-panel">
                        <header class="cz-panel__head">
                            <div>
                                <h3 class="cz-panel__title">Cotizaciones recientes</h3>
                                <p class="cz-panel__sub">Últimos documentos emitidos.</p>
                            </div>
                            <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('index', ['empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="cz-link">Ver todas</a>
                        </header>
                        <div class="cz-list">
                            @forelse ($recentQuotations as $quotation)
                                <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('view', ['record' => $quotation, 'empresa' => $selectedCompany->getKey()]) }}" x-on:click="loading = true" class="cz-list__row">
                                    <div class="cz-list__main">
                                        <p class="cz-list__title">{{ $quotation->quotation_number }}</p>
                                        <p class="cz-list__meta">{{ $quotation->valuation?->client_name }} · {{ $quotation->issued_at?->format('d/m/Y') }}</p>
                                    </div>
                                    <span class="cz-list__badge cz-list__badge--{{ strtolower($quotation->currency) }}">{{ $quotation->currency }}</span>
                                </a>
                            @empty
                                <p class="cz-list__empty">Aún no hay cotizaciones emitidas para esta empresa.</p>
                            @endforelse
                        </div>
                    </section>
                </div>
            @endif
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
                <div class="grid gap-5 md:grid-cols-3">
                    <div class="h-28 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                    <div class="h-28 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                    <div class="h-28 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
