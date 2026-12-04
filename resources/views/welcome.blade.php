<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ORBIT conecta los espacios de trabajo de JUSE Consultoría Integral en un mismo entorno.">
    <meta name="theme-color" content="#071321">
    <title>ORBIT | JUSE Consultoría Integral</title>

    <script>
        const savedTheme = localStorage.getItem('orbit-theme');
        if (savedTheme !== 'light') {
            document.documentElement.classList.add('dark');
        }
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
    <a class="orbit-skip-link" href="#contenido">Saltar al contenido</a>

    <div class="orbit-shell mx-3 my-3 flex min-h-[calc(100svh-1.5rem)] flex-col overflow-hidden rounded-[1.75rem]">
        <header class="orbit-header">
            <a href="{{ route('home') }}" aria-label="ORBIT, inicio" class="orbit-brand">
                <x-juse-mark class="orbit-brand__mark" />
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
            <section aria-labelledby="orbit-heading" class="orbit-intro">
                <h1 id="orbit-heading">Sistema centralizado <span>para JUSE</span></h1>
                <p>
                    ORBIT reúne Cotización y Administración en espacios de trabajo conectados.
                    Cada equipo accede a las herramientas que corresponden a su trabajo.
                </p>
                <a href="#espacios" class="orbit-intro__action">
                    Ver espacios de trabajo
                    <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="M5 12h14m-6-6 6 6-6 6"></path>
                    </svg>
                </a>
            </section>

            <section id="espacios" aria-labelledby="spaces-heading" class="orbit-spaces">
                <div class="orbit-space-heading">
                    <div>
                        <h2 id="spaces-heading">Espacios de trabajo</h2>
                        <p>Selecciona un área para continuar.</p>
                    </div>
                    <span class="orbit-space-heading__access">Acceso según tus permisos</span>
                </div>

                <div class="orbit-system" role="group" aria-label="Módulos de ORBIT">
                    <svg aria-hidden="true" class="orbit-system__tracks" fill="none" viewBox="0 0 800 600">
                        <ellipse cx="400" cy="300" rx="360" ry="205" stroke="currentColor" stroke-opacity=".22" stroke-width="1.2" transform="rotate(-17 400 300)"></ellipse>
                        <ellipse cx="400" cy="300" rx="278" ry="155" stroke="currentColor" stroke-opacity=".16" stroke-width="1" transform="rotate(24 400 300)"></ellipse>
                        <g class="orbit-system__moving-track">
                            <ellipse cx="400" cy="300" rx="342" ry="188" stroke="currentColor" stroke-opacity=".42" stroke-width="1.4" transform="rotate(11 400 300)"></ellipse>
                            <circle cx="736" cy="300" r="4.5" fill="var(--orbit-cyan)"></circle>
                        </g>
                        <circle cx="89" cy="170" r="2.5" fill="currentColor" fill-opacity=".72"></circle>
                        <circle cx="647" cy="480" r="2.5" fill="var(--orbit-cyan)" fill-opacity=".8"></circle>
                        <circle cx="565" cy="76" r="2" fill="currentColor" fill-opacity=".58"></circle>
                    </svg>

                    <div class="orbit-system__core" role="img" aria-label="ORBIT, sistema central de JUSE">
                        <x-juse-mark class="orbit-system__monogram" />
                        <span class="orbit-system__name">ORBIT</span>
                        <span class="orbit-system__owner">JUSE</span>
                    </div>

                    <a
                        href="{{ auth()->check() ? route('filament.cotizacion.home') : route('filament.cotizacion.auth.login') }}"
                        data-orbit-navigation
                        data-orbit-label="Abriendo Cotización"
                        aria-label="Abrir Cotización"
                        class="orbit-planet orbit-planet--quotation"
                    >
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
                    </a>

                    @if (! auth()->check() || auth()->user()->hasAnyRole(['super_admin', 'catalog_manager']))
                        <a
                            href="{{ auth()->check() ? route('filament.administracion.home') : route('filament.administracion.auth.login') }}"
                            data-orbit-navigation
                            data-orbit-label="Abriendo Administración"
                            aria-label="Abrir Administración"
                            class="orbit-planet orbit-planet--administration"
                        >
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
                        </a>
                    @endif
                </div>
            </section>
        </main>
    </div>

    <div class="orbit-loading-screen" data-orbit-loading-screen aria-hidden="true">
        <div class="orbit-loading-panel" role="status" aria-live="polite">
            <div class="orbit-loading-heading">
                <x-juse-mark class="orbit-loading__mark" />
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
