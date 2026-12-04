<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ORBIT conecta los espacios de trabajo de JUSE Consultoría Integral en un mismo entorno.">
    <meta name="theme-color" content="#f8fafc">
    <title>ORBIT | JUSE Consultoría Integral</title>

    <script>
        const savedTheme = localStorage.getItem('orbit-theme');
        if (savedTheme === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="orbit-shell relative mx-3 my-3 flex min-h-[calc(100svh-1.5rem)] flex-col overflow-hidden rounded-[1.75rem] border border-white shadow-[0_24px_80px_-40px_rgba(15,23,42,0.28)] dark:border-slate-800">
        <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-5 pt-5 sm:px-8 sm:pt-5">
            <a href="{{ route('home') }}" aria-label="ORBIT, inicio" class="inline-flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-2xl bg-slate-950 text-white shadow-lg shadow-blue-950/15 dark:bg-blue-500">
                    <x-orbit-mark class="size-7" />
                </span>
                <span>
                    <span class="block text-base font-black tracking-[0.16em]">ORBIT</span>
                    <span class="mt-0.5 block text-[0.62rem] font-semibold uppercase tracking-[0.13em] text-slate-500 dark:text-slate-400">JUSE Consultoría Integral</span>
                </span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                @if (! auth()->check() || auth()->user()->hasAnyRole(['super_admin', 'catalog_manager']))
                    <a
                        href="{{ auth()->check() ? route('filament.administracion.home') : route('filament.administracion.auth.login') }}"
                        data-orbit-navigation
                        data-orbit-label="Abriendo Administración"
                        class="rounded-full border border-slate-200 bg-white/80 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:border-slate-700 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:border-blue-500 dark:hover:text-blue-300"
                    >
                        Administración
                    </a>
                @endif
                <span class="hidden items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-2 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-slate-500 sm:inline-flex dark:border-slate-700 dark:bg-slate-900/70 dark:text-slate-400">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                    Entorno central
                </span>
                <button
                    type="button"
                    data-theme-toggle
                    aria-label="Cambiar tema"
                    aria-pressed="false"
                    class="grid size-10 place-items-center rounded-full border border-slate-200 bg-white/80 text-slate-500 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:border-slate-700 dark:bg-slate-900/80 dark:text-slate-400 dark:hover:border-blue-500 dark:hover:text-blue-300"
                >
                    <svg data-theme-icon="sun" aria-hidden="true" class="size-[1.1rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                    </svg>
                    <svg data-theme-icon="moon" aria-hidden="true" class="hidden size-[1.1rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                        <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"></path>
                    </svg>
                </button>
            </div>
        </header>

        <main class="relative z-10 mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-5 py-8 sm:px-8 sm:py-7">
            <section aria-labelledby="orbit-heading" class="grid items-center gap-7 lg:grid-cols-[0.9fr_1.1fr] lg:gap-12">
                <div class="max-w-xl">
                    <h1 id="orbit-heading" class="text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl">
                        JUSE, en una
                        <span class="block text-blue-700 dark:text-blue-300">misma órbita.</span>
                    </h1>
                    <p class="mt-4 max-w-lg text-sm leading-6 text-slate-600 sm:text-base dark:text-slate-300">
                        ORBIT reúne las áreas y procesos de la empresa en un solo entorno de trabajo.
                    </p>
                    <a href="#espacios" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-blue-800 transition hover:gap-3 dark:text-blue-300">
                        Explorar espacios
                        <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M5 12h14m-6-6 6 6-6 6"></path>
                        </svg>
                    </a>
                </div>

                <section id="espacios" aria-labelledby="spaces-heading" class="scroll-mt-8">
                    <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 id="spaces-heading" class="text-xl font-bold tracking-tight sm:text-2xl">Espacios de trabajo</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Un centro para cada área de JUSE.</p>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">1 activo · 7 en preparación</span>
                    </div>

                    <div class="orbit-system" aria-label="Espacios conectados a ORBIT">
                        <svg aria-hidden="true" class="orbit-system__tracks" fill="none" viewBox="0 0 704 368" preserveAspectRatio="none">
                            <ellipse cx="352" cy="184" rx="318" ry="148" stroke="#94a3b8" stroke-opacity=".28" stroke-width="1.2" transform="rotate(-12 352 184)"></ellipse>
                            <ellipse cx="352" cy="184" rx="245" ry="112" stroke="#60a5fa" stroke-opacity=".27" stroke-width="1.2" transform="rotate(22 352 184)"></ellipse>
                            <ellipse cx="352" cy="184" rx="165" ry="72" stroke="#94a3b8" stroke-opacity=".2" stroke-width="1" transform="rotate(-25 352 184)"></ellipse>
                            <circle cx="352" cy="184" r="3" fill="#38bdf8"></circle>
                            <circle cx="108" cy="91" r="3" fill="#60a5fa"></circle>
                            <circle cx="552" cy="283" r="3" fill="#38bdf8"></circle>
                        </svg>

                        <div class="orbit-system__core">
                            <x-orbit-mark class="size-8" />
                            <span class="text-[0.72rem] font-black tracking-[0.18em]">ORBIT</span>
                            <span class="text-[0.52rem] font-semibold uppercase tracking-[0.22em] text-blue-100">JUSE</span>
                        </div>

                        @foreach (['top', 'upper-right', 'lower-right', 'bottom', 'lower-left', 'left', 'upper-left'] as $position)
                            <div class="orbit-planet orbit-planet--pending orbit-planet--{{ $position }}">
                                <span aria-hidden="true" class="orbit-planet__symbol">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24">
                                        <ellipse cx="12" cy="12" rx="9" ry="3.6" stroke="currentColor" stroke-width="1.3" transform="rotate(-28 12 12)"></ellipse>
                                        <circle cx="12" cy="12" r="2" fill="currentColor"></circle>
                                    </svg>
                                </span>
                                <span class="orbit-planet__copy">
                                    <span class="orbit-planet__title">Próximamente</span>
                                    <span class="orbit-planet__detail">Área en preparación</span>
                                </span>
                            </div>
                        @endforeach

                        <a
                            href="{{ auth()->check() ? route('filament.cotizacion.home') : route('filament.cotizacion.auth.login') }}"
                            data-orbit-navigation
                            data-orbit-label="Abriendo Cotización"
                            aria-label="Abrir el espacio Cotización"
                            class="orbit-planet orbit-planet--available group focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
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
                                <span class="orbit-planet__detail">Gestión comercial · Disponible</span>
                            </span>
                            <svg aria-hidden="true" class="size-4 shrink-0 text-blue-700 transition-transform group-hover:translate-x-0.5 dark:text-blue-300" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                                <path d="M5 12h14m-6-6 6 6-6 6"></path>
                            </svg>
                        </a>
                    </div>
                </section>
            </section>
        </main>
    </div>

    <div class="orbit-loading-screen" data-orbit-loading-screen aria-hidden="true">
        <div class="orbit-loading-panel" role="status" aria-live="polite">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-50 text-blue-700 dark:bg-blue-400/10 dark:text-blue-300">
                    <x-orbit-mark class="size-6" />
                </span>
                <span class="font-semibold" data-orbit-loading-label>Abriendo espacio</span>
            </div>
            <div class="mt-5 grid gap-3" aria-hidden="true">
                <div class="orbit-loading-line w-2/3 animate-pulse"></div>
                <div class="orbit-loading-line w-full animate-pulse"></div>
                <div class="orbit-loading-line w-5/6 animate-pulse"></div>
            </div>
        </div>
    </div>
</body>
</html>
