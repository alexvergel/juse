<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="JUNOVA reúne los espacios de trabajo de JUSE Consultoría Integral.">
    <meta name="theme-color" content="#071321">
    @include('components.favicon-links')
    <title>JUNOVA</title>

    @include('components.theme-bootstrap')

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased">
    <a class="junova-skip-link" href="#contenido">Saltar al contenido</a>

    @php
        $user = auth()->user();
        $last = $user ? \App\Services\Workspaces::last($user) : null;
        $cards = [
            'cotizacion' => ['quotation', '#00aeda', 'Valorizaciones y cotizaciones'],
            'administracion' => ['administration', '#4a80b8', 'Empresas, personas y catálogos'],
            'marketing' => ['marketing', '#8b7cf6', 'Oportunidades y campañas'],
            'sistemas' => ['systems', '#1fae83', 'Soporte, equipos y servicios'],
        ];
        $links = [];
        foreach (\App\Services\Workspaces::LABELS as $id => $label) {
            $url = $user ? \App\Services\Workspaces::url($user, $id) : route('login', ['espacio' => $id]);
            if ($url) {
                $links[$id] = [$label, $url];
            }
        }
    @endphp

    <div class="junova-grid-background glow-cursor" data-glow-cursor>
        <canvas class="glow-cursor__canvas" data-glow-cursor-canvas aria-hidden="true"></canvas>

        <div class="glow-cursor__content">
            <div class="junova-portal">
                <x-junova-header :user="$user" />

                <main id="contenido" class="junova-main">
                    <section class="junova-workspaces" aria-labelledby="junova-workspaces-title">
                        <div class="junova-workspaces__heading">
                            @php
                                $greeting = $user ? \App\Services\Greeting::for($user->name, now('America/Lima')) : null;
                            @endphp
                            <h1 id="junova-workspaces-title">{{ $greeting['title'] ?? 'Espacios de trabajo' }}</h1>
                            <p>
                                @if ($user)
                                    {{ $greeting['message'] }} Hoy es {{ now('America/Lima')->locale('es')->translatedFormat('l j \d\e F') }}.
                                @else
                                    Cotización, administración, marketing y sistemas de JUSE, en un solo lugar.
                                @endif
                            </p>
                        </div>

                        @if ($links)
                            <div class="junova-workspace-grid">
                                @foreach ($links as $id => [$label, $url])
                                    @php([$art, $accent, $description] = $cards[$id])
                                    <a href="{{ $url }}" data-orbit-navigation data-orbit-label="Abriendo {{ $label }}"
                                       class="junova-workspace-card junova-workspace-card--simple"
                                       style="--chroma-accent: {{ $accent }}">
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <x-dynamic-component :component="'junova-'.$art.'-art'" class="junova-workspace-card__art" />
                                        </span>
                                        <span class="junova-workspace-card__content">
                                            <span>
                                                <span class="junova-workspace-card__title">{{ $label }}</span>
                                                <span class="junova-workspace-card__description">{{ $description }}</span>
                                            </span>
                                            <span class="junova-workspace-card__arrow" aria-hidden="true">
                                                <svg fill="none" viewBox="0 0 20 20">
                                                    <path d="M4.5 10h11m-4.5-4.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/>
                                                </svg>
                                            </span>
                                        </span>
                                        @if ($last === $id)
                                            <span class="junova-workspace-card__recent">Último acceso</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="junova-empty-state" role="status">
                                <p>No hay espacios de trabajo disponibles para tu cuenta.</p>
                            </div>
                        @endif
                    </section>
                </main>

                <footer class="junova-footer">
                    <span>© {{ date('Y') }} JUSE Consultoría Integral</span>
                    <span>Acceso solo para personal autorizado</span>
                </footer>
            </div>
        </div>
    </div>

    <div class="junova-loading-screen" data-orbit-loading-screen aria-hidden="true">
        <div class="junova-loading-panel" role="status" aria-live="polite">
            <x-juse-mark alt="" class="junova-loading-panel__mark" />
            <span data-orbit-loading-label>Abriendo espacio</span>
            <span class="junova-loading-panel__spinner" aria-hidden="true"></span>
        </div>
    </div>
</body>
</html>