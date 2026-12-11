@if (! ($totals['ready'] ?? false))
    <div class="cz-totals cz-totals--empty" role="status">
        <span class="cz-totals__empty-icon" aria-hidden="true">
            <x-filament::icon icon="heroicon-o-calculator" class="size-5" />
        </span>
        <p>{{ $totals['message'] ?? 'Completa los datos para ver el cálculo.' }}</p>
    </div>
@else
    <div class="cz-totals">
        <div class="cz-totals__hero">
            <p class="cz-totals__eyebrow">Total en soles</p>
            <p class="cz-totals__amount">S/ {{ $totals['total_pen'] }}</p>
        </div>

        <dl class="cz-totals__lines">
            <div>
                <dt>Subtotal</dt>
                <dd>S/ {{ $totals['subtotal_pen'] }}</dd>
            </div>
            <div>
                <dt>IGV</dt>
                <dd>S/ {{ $totals['tax_pen'] }}</dd>
            </div>
        </dl>

        <div class="cz-totals__usd">
            <div class="cz-totals__usd-head">
                <p class="cz-totals__eyebrow">Total en dólares</p>
                <p class="cz-totals__usd-amount">$ {{ $totals['total_usd'] }}</p>
            </div>
            <p class="cz-totals__hint">Subtotal $ {{ $totals['subtotal_usd'] }} · IGV $ {{ $totals['tax_usd'] }}</p>
        </div>

        <div class="cz-totals__weight">
            <span>Peso total estimado</span>
            <strong>{{ $totals['total_weight'] }} kg</strong>
        </div>
    </div>
@endif
