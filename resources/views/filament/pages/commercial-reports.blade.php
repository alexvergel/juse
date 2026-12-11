<x-filament-panels::page>
    <div class="cz-reports">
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
    </div>
</x-filament-panels::page>
