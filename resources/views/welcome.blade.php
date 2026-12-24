<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="JUNOVA es el portal digital privado de JUSE Consultoría Integral.">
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
        $now = now('America/Lima');
        $last = $user ? \App\Services\Workspaces::last($user) : null;
        $greeting = \App\Services\Greeting::for($user ? $user->name : null, $now);
        $cards = [
            'cotizacion' => ['quotation', '#00aeda', 'Valorizaciones y cotizaciones'],
            'administracion' => ['administration', '#4a80b8', 'Empresas, personas y catálogos'],
            'marketing' => ['marketing', '#8b7cf6', 'Oportunidades y campañas'],
            'sistemas' => ['systems', '#1fae83', 'Soporte, equipos y servicios'],
        ];
        $links = [];
        if ($user) {
            foreach (\App\Services\Workspaces::LABELS as $id => $label) {
                $url = \App\Services\Workspaces::url($user, $id);
                if ($url) {
                    $links[$id] = [$label, $url];
                }
            }
        }
    @endphp

    <div class="junova-grid-background glow-cursor" data-glow-cursor>
        <canvas class="glow-cursor__canvas" data-glow-cursor-canvas aria-hidden="true"></canvas>

        <div class="glow-cursor__content">
            <div class="junova-portal">
                @if (! $user)
                    @include('components.junova-welcome')
                @else
                    <x-junova-header :user="$user" />

                    <main id="contenido" class="junova-main">
                        <section class="junova-workspaces" aria-labelledby="junova-workspaces-title">
                            <div class="junova-workspaces__heading">
                                <h1 id="junova-workspaces-title">{{ $greeting['title'] }}</h1>
                                <p>
                                    {{ $greeting['message'] }} Hoy es {{ $now->locale('es')->translatedFormat('l j \d\e F') }}.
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
                                <section class="junova-company-note" aria-labelledby="junova-company-note-title">
                                    <div class="junova-company-note__identity" aria-hidden="true">
                                        <x-juse-mark alt="" class="junova-company-note__mark" />
                                    </div>
                                    <div class="junova-company-note__content">
                                        <h2 id="junova-company-note-title">JUSE Consultoría Integral</h2>
                                        <p>
                                            JUNOVA es el espacio digital de trabajo del equipo JUSE. El acceso a la información interna está reservado al personal autorizado.
                                        </p>
                                        <p class="junova-company-note__access" role="status">
                                            Tu cuenta no tiene acceso habilitado. Comunícate con un administrador si necesitas ayuda.
                                        </p>
                                    </div>
                                </section>
                            @endif
                        </section>
                    </main>

                    <footer class="junova-footer">
                        <span>© {{ date('Y') }} JUSE Consultoría Integral</span>
                        <span>Acceso solo para personal autorizado</span>
                    </footer>
                @endif
            </div>
        </div>
        <x-navigation-placeholder />
    </div>

</body>
</html>