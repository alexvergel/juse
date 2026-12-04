<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Valorizaciones del mes</p>
            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">{{ number_format($valuationCount) }}</p>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Operaciones registradas</p>
        </div>
        <div class="rounded-2xl border border-cyan-200 bg-cyan-50/70 p-5 shadow-sm dark:border-cyan-400/20 dark:bg-cyan-400/5">
            <p class="text-sm font-medium text-cyan-800 dark:text-cyan-300">Valorizado en soles</p>
            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">S/ {{ number_format((float) $valuationTotalPen, 2) }}</p>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Total de las valorizaciones del mes</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Cotizaciones del mes</p>
            <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">{{ number_format($quotationCount) }}</p>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Documentos emitidos</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Valorizaciones recientes</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Historial visible para tus empresas.</p>
                </div>
                <a href="{{ $valuationListUrl }}" class="text-sm font-semibold text-cyan-700 hover:text-cyan-900 dark:text-cyan-300 dark:hover:text-cyan-200">Ver historial</a>
            </div>

            <div class="mt-5 divide-y divide-slate-100 dark:divide-white/10">
                @forelse ($recentValuations as $valuation)
                    <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('view', [...$companyParameters, 'record' => $valuation]) }}" class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0">
                        <div>
                            <p class="font-medium text-slate-900 dark:text-white">{{ $valuation->client_name }}</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $valuation->company->legal_name }} · {{ $valuation->valued_at->format('d/m/Y') }}</p>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">S/ {{ number_format((float) $valuation->total_pen, 2) }}</p>
                    </a>
                @empty
                    <p class="py-6 text-sm text-slate-500 dark:text-slate-400">Aún no hay valorizaciones registradas.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Cotizaciones recientes</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Documentos emitidos desde las valorizaciones.</p>
                </div>
                <a href="{{ $quotationListUrl }}" class="text-sm font-semibold text-cyan-700 hover:text-cyan-900 dark:text-cyan-300 dark:hover:text-cyan-200">Ver cotizaciones</a>
            </div>

            <div class="mt-5 divide-y divide-slate-100 dark:divide-white/10">
                @forelse ($recentQuotations as $quotation)
                    <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('view', [...$companyParameters, 'record' => $quotation]) }}" class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0">
                        <div>
                            <p class="font-medium text-slate-900 dark:text-white">{{ $quotation->quotation_number }}</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $quotation->valuation->client_name }} · {{ $quotation->issued_at->format('d/m/Y') }}</p>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $quotation->currency }}</p>
                    </a>
                @empty
                    <p class="py-6 text-sm text-slate-500 dark:text-slate-400">Aún no hay cotizaciones emitidas.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-panels::page>
