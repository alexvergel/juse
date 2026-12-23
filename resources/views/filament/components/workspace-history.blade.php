<div class="space-y-4 break-words">
    @if ($item->details)<p class="whitespace-pre-line">{{ $item->details }}</p>@endif
    @if ($client)<p>Cliente · {{ $client }}</p>@endif
    @if ($quote)
        <p>Cotización · {{ $quote->quotation_number }} · {{ \App\Models\Quotation::STATES[$quote->commercialStatus()] }}
            @if (auth()->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('cotizacion')))
                <a class="underline" href="{{ route('filament.cotizacion.resources.cotizaciones.view', $quote) }}">Abrir cotización</a>
            @endif
        </p>
    @endif
    @if ($item->starts_on)<p>{{ $item->kind === 'campaign' ? 'Inicio' : 'Fecha de copia' }} · {{ $item->starts_on->format('d/m/Y') }}</p>@endif
    <h3 class="font-semibold">Historial de actividad</h3>
    <ol class="space-y-4">
        @foreach ($item->entries()->with('user')->get() as $entry)
            <li class="border-l-2 border-gray-200 pl-4 dark:border-gray-700">
                <p class="font-medium">{{ $entry->event }}</p>
                <small>{{ $entry->created_at->format('d/m/Y H:i') }} · {{ $entry->user?->name ?? 'Sistema' }}</small>
                @if ($entry->body)<p class="mt-2 whitespace-pre-line">{{ $entry->body }}</p>@endif
            </li>
        @endforeach
    </ol>
</div>
