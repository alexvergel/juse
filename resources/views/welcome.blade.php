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
        $canAccessQuotation = $user === null || (
            $quotationPanel !== null && $user->canAccessPanel($quotationPanel)
        );
        $canAccessAdministration = $user === null || (
            $administrationPanel !== null && $user->canAccessPanel($administrationPanel)
        );
    @endphp

    <div class="glow-cursor junova-glow-cursor" data-glow-cursor>
        <canvas class="glow-cursor__canvas" data-glow-cursor-canvas aria-hidden="true"></canvas>
        <div class="glow-cursor__content">
            <div class="junova-portal">
                <header class="junova-header">
                    <a href="{{ route('home') }}" aria-label="JUNOVA, inicio" class="junova-brand">
                        <x-juse-mark alt="" class="junova-brand__mark" />
                        <span class="junova-brand__copy">
                            <span class="junova-brand__name">JUNOVA</span>
                            <span class="junova-brand__subtitle">JUSE Consultoría Integral</span>
                        </span>
                    </a>

                    <div class="junova-header__actions">
                        @if (! $user)
                            <a
                                href="{{ route('registration.create') }}"
                                aria-label="Solicitar acceso a JUNOVA"
                                class="junova-header__link junova-header__link--secondary"
                            >
                                <span class="junova-header__link-full">Solicitar acceso</span>
                                <span class="junova-header__link-compact" aria-hidden="true">Solicitar</span>
                            </a>
                            <a
                                href="{{ route('login') }}"
                                aria-label="Iniciar sesión en JUNOVA"
                                class="junova-header__link junova-header__link--primary"
                            >
                                <span class="junova-header__link-full">Iniciar sesión</span>
                                <span class="junova-header__link-compact" aria-hidden="true">Entrar</span>
                            </a>
                        @endif
                        <button
                            type="button"
                            data-theme-toggle
                            aria-label="Cambiar a tema claro"
                            aria-pressed="true"
                            class="junova-theme-toggle"
                        >
                            <svg data-theme-icon="sun" aria-hidden="true" class="hidden size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="4.1" fill="currentColor" fill-opacity=".12"></circle>
                                <circle cx="12" cy="12" r="1.8" fill="#43D4F5" stroke="none"></circle>
                                <path d="M12 1.75v2.1m0 16.3v2.1m-10.25-10.25h2.1m16.3 0h2.1M4.75 4.75l1.48 1.48m11.54 11.54 1.48 1.48m0-14.5-1.48 1.48M6.23 17.77l-1.48 1.48"></path>
                            </svg>
                            <svg data-theme-icon="moon" aria-hidden="true" class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">
                                <path d="M20.15 15.28A8.8 8.8 0 0 1 8.72 3.85 8.8 8.8 0 1 0 20.15 15.28Z" fill="currentColor" fill-opacity=".12"></path>
                                <path d="m17.1 3.15.58 1.62 1.62.58-1.62.58-.58 1.62-.58-1.62-1.62-.58 1.62-.58Z" fill="#43D4F5" stroke="none"></path>
                                <circle cx="19.5" cy="12.3" r=".9" fill="#43D4F5" stroke="none"></circle>
                                <circle cx="6.7" cy="7.1" r=".65" fill="currentColor" stroke="none"></circle>
                            </svg>
                        </button>
                    </div>
                </header>

                <main id="contenido" class="junova-main">
                    <section class="junova-workspaces" aria-labelledby="junova-workspaces-title">
                        <div class="junova-workspaces__heading">
                            <h1 id="junova-workspaces-title">Espacios de trabajo</h1>
                            <p>Selecciona un espacio para continuar.</p>
                        </div>

                        @if ($canAccessQuotation || $canAccessAdministration)
                            <div class="junova-chroma-grid" data-chroma-grid>
                                @if ($canAccessQuotation)
                                    <a
                                        href="{{ $user ? route('filament.cotizacion.resources.valorizaciones.index') : route('login') }}"
                                        data-orbit-navigation
                                        data-orbit-label="Abriendo Cotización"
                                        data-chroma-card
                                        class="junova-workspace-card"
                                        style="--chroma-accent: #00aeda"
                                    >
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <svg class="junova-workspace-card__art" fill="none" viewBox="0 0 360 220">
                                                <g class="junova-workspace-card__layer junova-workspace-card__layer--back">
                                                    <g transform="translate(125 110) rotate(-14)">
                                                        <rect class="junova-art__surface" x="-58" y="-72" width="116" height="144" rx="10"></rect>
                                                        <path class="junova-art__line" d="M-38 -45h76m-76 13h52M-38 2h76m-76 14h58m-58 14h68"></path>
                                                    </g>
                                                </g>
                                                <g class="junova-workspace-card__layer junova-workspace-card__layer--middle">
                                                    <g transform="translate(180 108) rotate(-3)">
                                                        <rect class="junova-art__surface" x="-58" y="-72" width="116" height="144" rx="10"></rect>
                                                        <rect class="junova-art__accent" x="-38" y="-50" width="32" height="28" rx="7"></rect>
                                                        <path class="junova-art__accent-line" d="M-30 -36h16m-8-8v16"></path>
                                                        <path class="junova-art__line" d="M4 -44h25M4 -31h35m-73 37h68m-68 14h68m-68 14h43"></path>
                                                    </g>
                                                </g>
                                                <g class="junova-workspace-card__layer junova-workspace-card__layer--front">
                                                    <g transform="translate(235 110) rotate(9)">
                                                        <rect class="junova-art__surface" x="-58" y="-72" width="116" height="144" rx="10"></rect>
                                                        <path class="junova-art__accent-line" d="M-37 -45h30"></path>
                                                        <path class="junova-art__line" d="M-37 -30h66m-66 37h66m-66 14h66m-66 14h44"></path>
                                                        <rect class="junova-art__accent" x="8" y="42" width="21" height="10" rx="5"></rect>
                                                    </g>
                                                </g>
                                            </svg>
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
                                        data-chroma-card
                                        class="junova-workspace-card"
                                        style="--chroma-accent: #4a80b8"
                                    >
                                        <span class="junova-workspace-card__visual" aria-hidden="true">
                                            <svg class="junova-workspace-card__art" fill="none" viewBox="0 0 360 220">
                                                <g class="junova-workspace-card__layer junova-workspace-card__layer--back">
                                                    <g transform="translate(125 110) rotate(-14)">
                                                        <rect class="junova-art__surface" x="-58" y="-68" width="116" height="136" rx="12"></rect>
                                                        <circle class="junova-art__accent" cx="-29" cy="-35" r="11"></circle>
                                                        <path class="junova-art__line" d="M-10 -40h45m-45 12h32m-61 34h69m-69 14h53"></path>
                                                    </g>
                                                </g>
                                                <g class="junova-workspace-card__layer junova-workspace-card__layer--middle">
                                                    <g transform="translate(180 108) rotate(-3)">
                                                        <rect class="junova-art__surface" x="-58" y="-68" width="116" height="136" rx="12"></rect>
                                                        <circle class="junova-art__accent" cx="-29" cy="-35" r="11"></circle>
                                                        <path class="junova-art__line" d="M-10 -40h45m-45 12h32m-61 34h69m-69 14h53"></path>
                                                        <path class="junova-art__accent-line" d="M24 42h12"></path>
                                                    </g>
                                                </g>
                                                <g class="junova-workspace-card__layer junova-workspace-card__layer--front">
                                                    <g transform="translate(235 110) rotate(9)">
                                                        <rect class="junova-art__surface" x="-58" y="-68" width="116" height="136" rx="12"></rect>
                                                        <circle class="junova-art__accent" cx="-29" cy="-35" r="11"></circle>
                                                        <path class="junova-art__line" d="M-10 -40h45m-45 12h32m-61 34h69m-69 14h53"></path>
                                                        <path class="junova-art__highlight" d="m19 41 5 5 10-11"></path>
                                                    </g>
                                                </g>
                                            </svg>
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
                            </div>
                        @else
                            <div class="junova-empty-state" role="status">
                                <p>No hay espacios de trabajo disponibles para tu cuenta.</p>
                            </div>
                        @endif
                    </section>
                </main>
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
