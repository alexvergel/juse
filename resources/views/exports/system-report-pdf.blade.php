<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de {{ $reportTitle }}</title>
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
        @page { margin: 32px 36px 48px; size: A4 portrait; }
        body { color: #172033; font-family: 'Plus Jakarta Sans', DejaVu Sans, sans-serif; font-size: 8px; }
        .header { border-bottom: 3px solid #087f99; margin-bottom: 16px; padding-bottom: 12px; }
        .logo { float: right; height: 42px; max-width: 115px; object-fit: contain; }
        .brand { color: #0f2942; font-size: 20px; font-weight: 700; }
        .system { color: #087f99; font-size: 9px; font-weight: 700; margin-top: 2px; text-transform: uppercase; letter-spacing: .04em; }
        .company { color: #334155; font-size: 10px; font-weight: 700; margin-top: 7px; }
        .generated { color: #657187; font-size: 8px; margin-top: 4px; }
        .summary { border-collapse: collapse; margin: 0 0 14px; width: 100%; }
        .summary td { background: #f4f7fa; border: 1px solid #d7dee8; padding: 8px 10px; vertical-align: top; }
        .summary .count { color: #0f2942; font-size: 12px; font-weight: 700; text-align: right; white-space: nowrap; }
        .filter { color: #475569; }
        .filter strong { color: #0f2942; }
        .data { border-collapse: collapse; table-layout: fixed; width: 100%; }
        .data th { background: #0f2942; color: #fff; font-size: 7px; font-weight: 700; text-align: left; }
        .data th, .data td { border: 1px solid #d7dee8; padding: 4px 5px; vertical-align: top; }
        .data td { color: #293548; }
        .data tbody tr:nth-child(even) { background: #f4f7fa; }
        .compact-list { border: 1px solid #d7dee8; width: 100%; }
        .compact-row { border-bottom: 1px solid #d7dee8; color: #293548; padding: 5px 7px; overflow-wrap: anywhere; }
        .compact-row:nth-child(even) { background: #f4f7fa; }
        .compact-row:last-child { border-bottom: 0; }
        .complete-record { margin-bottom: 16px; page-break-inside: avoid; }
        .complete-record h2 { background: #0f2942; border-left: 5px solid #087f99; color: #fff; font-size: 13px; margin: 0; padding: 9px 11px; }
        .detail-grid { border-collapse: collapse; width: 100%; }
        .detail-grid td { border: 1px solid #d7dee8; padding: 6px 7px; vertical-align: top; width: 25%; overflow-wrap: anywhere; }
        .detail-grid .label { background: #e8f8fb; color: #087f99; font-size: 7px; font-weight: 700; }
        .detail-grid .value { color: #172033; }
        .empty { color: #657187; text-align: center; }
        .footer { border-top: 1px solid #d7dee8; bottom: -28px; color: #657187; font-size: 8px; left: 0; padding-top: 6px; position: fixed; right: 0; }
        .page-number { float: right; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    <header class="header">
        @if ($systemLogo)
            <img class="logo" src="{{ $systemLogo }}" alt="JUNOVA">
        @endif
        <div class="brand">Reporte de {{ $reportTitle }}</div>
        <div class="system">JUNOVA · Sistema centralizado</div>
        @if ($companyName)
            <div class="company">{{ $companyName }}</div>
        @endif
        <div class="generated">Generado el {{ $generatedAt }}</div>
    </header>

    <table class="summary">
        <tr>
            <td>
                <strong>Filtros aplicados</strong><br>
                <span class="filter">
                    @forelse ($filterSummary as $index => $filter)
                        @if ($index > 0) &nbsp; · &nbsp; @endif
                        <strong>{{ $filter['label'] }}:</strong> {{ $filter['value'] }}
                    @empty
                        Sin filtros
                    @endforelse
                </span>
            </td>
            <td class="count">
                {{ number_format($resultCount) }} {{ $resultCount === 1 ? 'registro' : 'registros' }}
            </td>
        </tr>
    </table>

    @if ($completeData && in_array($reportType, ['companies', 'clients', 'employees', 'areas'], true))
        @forelse ($rows as $row)
            <section class="complete-record">
                <h2>{{ $row[0] ?? '—' }}</h2>
                <table class="detail-grid">
                    @foreach ($columns as $columnIndex => $column)
                        @if ($loop->first || $loop->index % 2 === 0)
                            <tr>
                        @endif
                        <td class="label">{{ $column }}</td>
                        <td class="value">{{ $row[$columnIndex] ?? '—' }}</td>
                        @if ($loop->last || $loop->index % 2 === 1)
                            </tr>
                        @endif
                    @endforeach
                </table>
            </section>
        @empty
            <div class="empty">No hay registros que coincidan con los criterios seleccionados.</div>
        @endforelse
    @elseif ($completeData)
        @forelse ($rows as $row)
            @php
                $line = collect($columns)
                    ->map(fn (string $column, int $index): string => $column.': '.($row[$index] ?? '—'))
                    ->implode(' · ');
            @endphp
            <div class="compact-list">
                <div class="compact-row">{{ $line }}</div>
            </div>
        @empty
            <div class="empty">No hay registros que coincidan con los criterios seleccionados.</div>
        @endforelse
    @else
        <table class="data">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td>{{ is_float($value) ? number_format($value, 4, '.', ',') : $value }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td class="empty" colspan="{{ count($columns) }}">No hay registros que coincidan con los criterios seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <footer class="footer">
        JUNOVA · Reportes
        <span class="page-number">Página </span>
    </footer>
</body>
</html>
