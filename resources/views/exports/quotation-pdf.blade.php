<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $quotation->quotation_number }}</title>
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 400;
            src: url("{{ 'file:///'.ltrim(str_replace('\\', '/', public_path('fonts/plus-jakarta-sans/plus-jakarta-sans-regular.ttf')), '/') }}") format('truetype');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 700;
            src: url("{{ 'file:///'.ltrim(str_replace('\\', '/', public_path('fonts/plus-jakarta-sans/plus-jakarta-sans-bold.ttf')), '/') }}") format('truetype');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: italic;
            font-weight: 400;
            src: url("{{ 'file:///'.ltrim(str_replace('\\', '/', public_path('fonts/plus-jakarta-sans/plus-jakarta-sans-italic.ttf')), '/') }}") format('truetype');
        }
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: italic;
            font-weight: 700;
            src: url("{{ 'file:///'.ltrim(str_replace('\\', '/', public_path('fonts/plus-jakarta-sans/plus-jakarta-sans-bold-italic.ttf')), '/') }}") format('truetype');
        }
        @page { margin: 32px 38px; }
        body { color: #172033; font-family: 'Plus Jakarta Sans', DejaVu Sans, sans-serif; font-size: 10px; }
        .header { border-bottom: 3px solid {{ $quotation->issuer_primary_color ?: '#1e3a8a' }}; margin-bottom: 24px; padding-bottom: 14px; }
        .brand { color: {{ $quotation->issuer_primary_color ?: '#1e3a8a' }}; font-size: 21px; font-weight: bold; }
        .logo { float: right; height: 52px; max-width: 150px; object-fit: contain; }
        .muted { color: #657187; }
        .grid { width: 100%; }
        .grid td { padding: 3px 8px 3px 0; vertical-align: top; width: 50%; }
        h2 { color: {{ $quotation->issuer_primary_color ?: '#1e3a8a' }}; font-size: 12px; margin: 20px 0 8px; }
        table.items { border-collapse: collapse; margin-top: 8px; width: 100%; }
        .items th { background: {{ $quotation->issuer_primary_color ?: '#1e3a8a' }}; color: #fff; font-weight: bold; }
        .items th, .items td { border: 1px solid #d6dce7; padding: 7px; }
        .items td.number, .totals td.amount { text-align: right; white-space: nowrap; }
        .totals { border-collapse: collapse; margin-left: auto; margin-top: 14px; width: 42%; }
        .totals td { border-bottom: 1px solid #d6dce7; padding: 6px; }
        .totals tr:last-child { background: #eef2ff; color: {{ $quotation->issuer_primary_color ?: '#1e3a8a' }}; font-size: 12px; font-weight: bold; }
        .conditions { background: #f5f7fb; border-radius: 5px; margin-top: 18px; padding: 10px; }
        @if ($quotation->issuer_layout === 'Compacta')
            .items th, .items td, .totals td { padding: 3px 5px; }
            .header { margin-bottom: 10px; padding-bottom: 7px; }
            h2 { margin: 10px 0 4px; }
        @endif
    </style>
</head>
<body>
    <div class="header">
        @if ($issuerLogo)
            <img class="logo" src="{{ $issuerLogo }}" alt="Logo de {{ $quotation->issuer_name }}">
        @endif
        <div class="brand">{{ $quotation->issuer_name }}</div>
        <div class="muted">
            @if ($quotation->issuer_tax_id) RUC: {{ $quotation->issuer_tax_id }} @endif
            @if ($quotation->issuer_phone) &nbsp; | &nbsp; {{ $quotation->issuer_phone }} @endif
            @if ($quotation->issuer_email) &nbsp; | &nbsp; {{ $quotation->issuer_email }} @endif
        </div>
        @if ($quotation->issuer_fiscal_address)
            <div class="muted">{{ $quotation->issuer_fiscal_address }}</div>
        @endif
    </div>

    <table class="grid">
        <tr>
            <td><strong>COTIZACIÓN {{ $quotation->quotation_number }}</strong></td>
            <td><strong>Fecha:</strong> {{ $quotation->issued_at->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>Cliente:</strong> {{ $valuation->client_name }}</td>
            <td><strong>RUC / documento:</strong> {{ $valuation->client_tax_id ?: '—' }}</td>
        </tr>
        <tr>
            <td><strong>Domicilio fiscal:</strong> {{ $valuation->client_fiscal_address ?: '—' }}</td>
            <td><strong>Lugar de entrega:</strong> {{ $quotation->delivery_address ?: '—' }}</td>
        </tr>
        <tr>
            <td><strong>Correo:</strong> {{ $valuation->client_email ?: '—' }}</td>
            <td><strong>Teléfono:</strong> {{ $valuation->client_phone ?: '—' }}</td>
        </tr>
    </table>

    <h2>Detalle de productos</h2>
    <table class="items">
        <thead>
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th>Cant.</th>
                <th>Precio unitario ({{ $currency }})</th>
                <th>Importe ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                @php
                    $unitPrice = $currency === 'PEN' ? $item->unit_price_pen : $item->unit_price_usd;
                    $lineTotal = $currency === 'PEN' ? $item->line_total_pen : $item->line_total_usd;
                @endphp
                <tr>
                    <td>{{ $item->product_code }}</td>
                    <td>{{ $item->product_description }}</td>
                    <td class="number">{{ number_format((float) $item->quantity, 2, '.', ',') }}</td>
                    <td class="number">{{ number_format((float) $unitPrice, 2, '.', ',') }}</td>
                    <td class="number">{{ number_format((float) $lineTotal, 2, '.', ',') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="amount">{{ $currency }} {{ number_format((float) $subtotal, 2, '.', ',') }}</td>
        </tr>
        <tr>
            <td>IGV</td>
            <td class="amount">{{ $currency }} {{ number_format((float) $tax, 2, '.', ',') }}</td>
        </tr>
        <tr>
            <td>Total</td>
            <td class="amount">{{ $currency }} {{ number_format((float) $total, 2, '.', ',') }}</td>
        </tr>
    </table>

    <div class="conditions">
        <strong>Condiciones comerciales</strong><br>
        Forma de pago: {{ $quotation->payment_method }}
        @if ($quotation->validity_days) &nbsp; | &nbsp; Validez: {{ $quotation->validity_days }} días @endif
        @if ($quotation->payment_due_days !== null) &nbsp; | &nbsp; Plazo de pago: {{ $quotation->payment_due_days }} días @endif
        @if ($quotation->delivery_term) <br>Plazo de entrega: {{ $quotation->delivery_term }} @endif
        @if ($quotation->request_number) <br>N.º de solicitud: {{ $quotation->request_number }} @endif
        @if ($quotation->delivery_responsible) <br>Responsable de entrega: {{ $quotation->delivery_responsible }} @endif
    </div>
</body>
</html>
