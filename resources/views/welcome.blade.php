<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ORBIT reúne Operaciones, Reportes y Base Integral de Trabajo para las áreas de JUSE.">
    <meta name="theme-color" content="#071321">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/orbit-mark.svg') }}" sizes="any">
    <title>ORBIT | Operaciones, Reportes y Base Integral de Trabajo</title>

    @include('components.theme-bootstrap')

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
    <a class="orbit-skip-link" href="#contenido">Saltar al contenido</a>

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

    <div class="orbit-shell flex flex-col overflow-hidden">
        <canvas class="orbit-starfield" data-orbit-starfield aria-hidden="true"></canvas>

        <header class="orbit-header">
            <a href="{{ route('home') }}" aria-label="ORBIT, inicio" class="orbit-brand">
                <x-juse-mark alt="" class="orbit-brand__mark" />
                <span class="orbit-brand__copy">
                    <span class="orbit-brand__name">ORBIT</span>
                    <span class="orbit-brand__subtitle">JUSE Consultoría Integral</span>
                </span>
            </a>

            <div class="orbit-header__actions">
                <span class="orbit-environment">
                    <span class="orbit-environment__signal" aria-hidden="true"></span>
                    Entorno central
                </span>
                @if (! $user)
                    <a
                        href="{{ route('registration.create') }}"
                        aria-label="Solicitar acceso a ORBIT"
                        class="orbit-access-link"
                    >
                        <span class="orbit-access-link__full">Solicitar acceso</span>
                        <span class="orbit-access-link__compact" aria-hidden="true">Registro</span>
                    </a>
                    <a
                        href="{{ route('login') }}"
                        aria-label="Iniciar sesión en ORBIT"
                        class="orbit-access-link orbit-access-link--quiet"
                    >
                        <span class="orbit-access-link__full">Iniciar sesión</span>
                        <span class="orbit-access-link__compact" aria-hidden="true">Entrar</span>
                    </a>
                @endif
                <button
                    type="button"
                    data-theme-toggle
                    aria-label="Cambiar a tema claro"
                    aria-pressed="true"
                    class="orbit-theme-toggle"
                >
                    <svg data-theme-icon="sun" aria-hidden="true" class="hidden size-[1.1rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                    </svg>
                    <svg data-theme-icon="moon" aria-hidden="true" class="size-[1.1rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                        <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"></path>
                    </svg>
                </button>
            </div>
        </header>

        <main id="contenido" class="orbit-home">
            <section id="espacios" aria-label="Espacios de trabajo" class="orbit-spaces">
                <div
                    class="orbit-system"
                    data-orbit-system
                    data-orbit-paused="false"
                    role="group"
                    aria-label="Espacios de trabajo de ORBIT"
                    aria-describedby="orbit-interaction-help"
                >
                    <p id="orbit-interaction-help" class="sr-only">
                        ORBIT significa Operaciones, Reportes y Base Integral de Trabajo.
                        Arrastra los módulos para reubicarlos y arrastra los trazos de las órbitas para girarlos.
                        Selecciona un módulo para abrir su espacio de trabajo.
                    </p>

                    <svg
                        aria-hidden="true"
                        data-orbit-tracks
                        class="orbit-system__tracks"
                        fill="none"
                        viewBox="0 0 900 900"
                    >
                        <g class="orbit-system__track orbit-system__track--outer">
                            <ellipse cx="450" cy="450" rx="360" ry="205" stroke="currentColor" stroke-opacity=".3" stroke-width="1.2" transform="rotate(-17 450 450)"></ellipse>
                            <circle cx="810" cy="450" r="4.5" fill="var(--orbit-cyan)"></circle>
                        </g>
                        <g class="orbit-system__track orbit-system__track--middle">
                            <ellipse cx="450" cy="450" rx="278" ry="155" stroke="currentColor" stroke-opacity=".24" stroke-width="1" transform="rotate(24 450 450)"></ellipse>
                            <circle cx="728" cy="450" r="3" fill="currentColor"></circle>
                        </g>
                        <g class="orbit-system__track orbit-system__track--inner">
                            <ellipse cx="450" cy="450" rx="342" ry="188" stroke="currentColor" stroke-opacity=".48" stroke-width="1.4" transform="rotate(11 450 450)"></ellipse>
                            <circle cx="792" cy="450" r="3.5" fill="var(--orbit-cyan)"></circle>
                        </g>
                        <circle cx="139" cy="320" r="2.5" fill="currentColor" fill-opacity=".72"></circle>
                        <circle cx="697" cy="630" r="2.5" fill="var(--orbit-cyan)" fill-opacity=".8"></circle>
                        <circle cx="615" cy="226" r="2" fill="currentColor" fill-opacity=".58"></circle>
                    </svg>

                    <div class="orbit-system__core" role="img" aria-label="Isotipo de JUSE">
                        <x-juse-mark alt="" class="orbit-system__monogram" />
                    </div>

                    @if ($canAccessQuotation)
                        <a
                            href="{{ $user ? route('filament.cotizacion.home') : route('login') }}"
                            data-orbit-navigation
                            data-orbit-draggable
                            draggable="false"
                            data-orbit-label="Abriendo Cotización"
                            aria-label="Abrir Cotización"
                            class="orbit-planet orbit-planet--quotation"
                        >
                        <span class="orbit-planet__surface">
                            <span aria-hidden="true" class="orbit-planet__symbol">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24">
                                    <ellipse cx="12" cy="12" rx="9" ry="3.6" stroke="currentColor" stroke-width="1.4" transform="rotate(-28 12 12)"></ellipse>
                                    <ellipse cx="12" cy="12" rx="9" ry="3.6" stroke="currentColor" stroke-opacity=".7" stroke-width="1.2" transform="rotate(28 12 12)"></ellipse>
                                    <circle cx="12" cy="12" r="2" fill="currentColor"></circle>
                                </svg>
                            </span>
                            <span class="orbit-planet__copy">
                                <span class="orbit-planet__title">Cotización</span>
                                <span class="orbit-planet__detail">Valorizaciones y cotizaciones</span>
                            </span>
                            <svg aria-hidden="true" class="orbit-planet__arrow" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                                <path d="M5 12h14m-6-6 6 6-6 6"></path>
                            </svg>
                        </span>
                        </a>
                    @endif

                    @if ($canAccessAdministration)
                        <a
                            href="{{ $user ? route('filament.administracion.home') : route('login') }}"
                            data-orbit-navigation
                            data-orbit-draggable
                            draggable="false"
                            data-orbit-label="Abriendo Administración"
                            aria-label="Abrir Administración"
                            class="orbit-planet orbit-planet--administration"
                        >
                            <span class="orbit-planet__surface">
                                <span aria-hidden="true" class="orbit-planet__symbol">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24">
                                        <ellipse cx="12" cy="12" rx="9" ry="3.6" stroke="currentColor" stroke-width="1.4" transform="rotate(-28 12 12)"></ellipse>
                                        <ellipse cx="12" cy="12" rx="9" ry="3.6" stroke="currentColor" stroke-opacity=".7" stroke-width="1.2" transform="rotate(28 12 12)"></ellipse>
                                        <circle cx="12" cy="12" r="2" fill="currentColor"></circle>
                                    </svg>
                                </span>
                                <span class="orbit-planet__copy">
                                    <span class="orbit-planet__title">Administración</span>
                                    <span class="orbit-planet__detail">Usuarios, roles y datos maestros</span>
                                </span>
                                <svg aria-hidden="true" class="orbit-planet__arrow" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path d="M5 12h14m-6-6 6 6-6 6"></path>
                                </svg>
                            </span>
                        </a>
                    @endif
                </div>
            </section>
        </main>
    </div>

    <span class="orbit-cursor" data-orbit-cursor aria-hidden="true">
        <span class="orbit-cursor__ring"></span>
        <span class="orbit-cursor__dot"></span>
    </span>

    <div class="orbit-loading-screen" data-orbit-loading-screen aria-hidden="true">
        <div class="orbit-loading-panel" role="status" aria-live="polite">
            <div class="orbit-loading-heading">
                <x-juse-mark alt="" class="orbit-loading__mark" />
                <span data-orbit-loading-label>Abriendo espacio</span>
            </div>
            <div class="orbit-loading-lines" aria-hidden="true">
                <div class="orbit-loading-line orbit-loading-line--short"></div>
                <div class="orbit-loading-line"></div>
                <div class="orbit-loading-line orbit-loading-line--medium"></div>
            </div>
        </div>
    </div>
</body>
</html>
