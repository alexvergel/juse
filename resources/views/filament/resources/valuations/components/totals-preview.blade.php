@if (! ($totals['ready'] ?? false))
    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-slate-400">
        {{ $totals['message'] ?? 'Completa los datos para ver el cálculo.' }}
    </div>
@else
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-xl border border-teal-200 bg-teal-50/80 p-4 dark:border-teal-400/20 dark:bg-teal-400/5">
            <p class="text-xs font-semibold uppercase tracking-wide text-teal-800 dark:text-teal-300">Total en soles</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">S/ {{ $totals['total_pen'] }}</p>
            <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">Subtotal S/ {{ $totals['subtotal_pen'] }} · IGV S/ {{ $totals['tax_pen'] }}</p>
        </div>
        <div class="rounded-xl border border-sky-200 bg-sky-50/80 p-4 dark:border-sky-400/20 dark:bg-sky-400/5">
            <p class="text-xs font-semibold uppercase tracking-wide text-sky-800 dark:text-sky-300">Total en dólares</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">$ {{ $totals['total_usd'] }}</p>
            <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">Subtotal $ {{ $totals['subtotal_usd'] }} · IGV $ {{ $totals['tax_usd'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Peso total</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $totals['total_weight'] }} kg</p>
            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Estimado según el catálogo</p>
        </div>
    </div>
@endif
