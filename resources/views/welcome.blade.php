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
        $quotationPanel = \Filament\Facades\Filament::getPanel('cotizacion', isStrict: false);
        $administrationPanel = \Filament\Facades\Filament::getPanel('administracion', isStrict: false);
        $marketingPanel = \Filament\Facades\Filament::getPanel('marketing', isStrict: false);
        $systemsPanel = \Filament\Facades\Filament::getPanel('sistemas', isStrict: false);
        $canAccessQuotation = $user === null || (
            $quotationPanel !== null && $user->canAccessPanel($quotationPanel)
        );
        $canAccessAdministration = $user === null || (
            $administrationPanel !== null && $user->canAccessPanel($administrationPanel)
        );
        $canAccessMarketing = $user === null || (
            $marketingPanel !== null && $user->canAccessPanel($marketingPanel)
        );
        $canAccessSystems = $user === null || (
            $systemsPanel !== null && $user->canAccessPanel($systemsPanel)
        );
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

                        @if ($canAccessQuotation || $canAccessAdministration || $canAccessMarketing || $canAccessSystems)
                            <div class="junova-workspace-grid">
                                @if ($canAccessQuotation)
                                    <a
                                        href="{{ $user ? route('filament.cotizacion.resources.valorizaciones.index') : route('login') }}"
                                        data-orbit-navigation
                                        data-orbit-label="Abriendo Cotización"
                                        class="junova-workspace-card junova-workspace-card--simple"
                                        style="--chroma-accent: #00aeda"
                                    >
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <x-junova-quotation-art class="junova-workspace-card__art" />
                                        </span>
                                        <span class="junova-workspace-card__content">
                                            <span class="junova-workspace-card__title">Cotización</span>
                                            <span class="junova-workspace-card__arrow" aria-hidden="true">
                                                <svg aria-hidden="true" fill="none" viewBox="0 0 20 20">
                                                    <path d="M4.5 10h11m-4.5-4.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                                                </svg>
                                            </span>
                                        </span>
                                    </a>
                                @endif

                                @if ($canAccessAdministration)
                                    <a
                                        href="{{ $user ? route('filament.administracion.pages.administration-dashboard') : route('login') }}"
                                        data-orbit-navigation
                                        data-orbit-label="Abriendo Administración"
                                        class="junova-workspace-card junova-workspace-card--simple"
                                        style="--chroma-accent: #4a80b8"
                                    >
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <x-junova-administration-art class="junova-workspace-card__art" />
                                        </span>
                                        <span class="junova-workspace-card__content">
                                            <span class="junova-workspace-card__title">Administración</span>
                                            <span class="junova-workspace-card__arrow" aria-hidden="true">
                                                <svg aria-hidden="true" fill="none" viewBox="0 0 20 20">
                                                    <path d="M4.5 10h11m-4.5-4.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                                                </svg>
                                            </span>
                                        </span>
                                    </a>
                                @endif

                                @if ($canAccessMarketing)
                                    <a
                                        href="{{ $user ? $marketingPanel->getUrl() : route('login') }}"
                                        data-orbit-navigation
                                        data-orbit-label="Abriendo Marketing"
                                        class="junova-workspace-card junova-workspace-card--simple"
                                        style="--chroma-accent: #8b7cf6"
                                    >
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <x-junova-marketing-art class="junova-workspace-card__art" />
                                        </span>
                                        <span class="junova-workspace-card__content">
                                            <span class="junova-workspace-card__title">Marketing</span>
                                            <span class="junova-workspace-card__arrow" aria-hidden="true">
                                                <svg aria-hidden="true" fill="none" viewBox="0 0 20 20">
                                                    <path d="M4.5 10h11m-4.5-4.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                                                </svg>
                                            </span>
                                        </span>
                                    </a>
                                @endif

                                @if ($canAccessSystems)
                                    <a
                                        href="{{ $user ? $systemsPanel->getUrl() : route('login') }}"
                                        data-orbit-navigation
                                        data-orbit-label="Abriendo Sistemas"
                                        class="junova-workspace-card junova-workspace-card--simple"
                                        style="--chroma-accent: #1fae83"
                                    >
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <x-junova-systems-art class="junova-workspace-card__art" />
                                        </span>
                                        <span class="junova-workspace-card__content">
                                            <span class="junova-workspace-card__title">Sistemas</span>
                                            <span class="junova-workspace-card__arrow" aria-hidden="true">
                                                <svg aria-hidden="true" fill="none" viewBox="0 0 20 20">
                                                    <path d="M4.5 10h11m-4.5-4.5 4.5 4.5-4.5 4.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                                                </svg>
                                            </span>
                                        </span>
                                    </a>
                                @endif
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