<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="JUSE organiza el flujo de valorización, catálogo y destinatarios de tu empresa en un solo lugar.">
        <title>JUSE | Gestión comercial clara</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="overflow-x-hidden bg-slate-50 font-sans text-slate-900 antialiased dark:bg-juse-navy dark:text-white">
        <div class="relative isolate min-h-screen overflow-hidden">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
                <div class="juse-float absolute -left-40 top-32 size-96 rounded-full bg-juse-teal/15 blur-3xl"></div>
                <div class="juse-float absolute -right-36 top-96 size-96 rounded-full bg-juse-coral/10 blur-3xl [animation-delay:1.5s]"></div>
            </div>

            <header class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-6 lg:px-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3" aria-label="JUSE, inicio">
                    <span class="grid size-11 place-items-center rounded-2xl bg-juse-navy text-lg font-black text-juse-lime shadow-lg shadow-juse-navy/15 dark:bg-white dark:text-juse-navy">J</span>
                    <span class="text-xl font-extrabold tracking-[0.18em]">JUSE</span>
                </a>

                <nav aria-label="Navegación principal" class="flex items-center gap-3 sm:gap-6">
                    <a href="#flujo" class="hidden text-sm font-medium text-slate-600 transition hover:text-juse-teal dark:text-slate-300 dark:hover:text-juse-lime sm:inline">Cómo funciona</a>
                    <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex items-center gap-2 rounded-full bg-juse-navy px-5 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-juse-teal focus-visible:ring-offset-2 dark:bg-white dark:text-juse-navy dark:hover:bg-juse-lime dark:focus-visible:ring-offset-juse-navy">
                        Ingresar
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 20 20" fill="none">
                            <path d="M4.167 10h11.666m0 0-5-5m5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </nav>
            </header>

            <main>
                <section class="mx-auto grid max-w-7xl items-center gap-16 px-6 pb-20 pt-12 lg:grid-cols-[1.05fr_0.95fr] lg:px-8 lg:pb-28 lg:pt-16">
                    <div class="max-w-2xl">
                        <div class="inline-flex items-center gap-2 rounded-full border border-juse-teal/20 bg-white/70 px-4 py-2 text-xs font-bold uppercase tracking-[0.16em] text-slate-700 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                            <span class="size-2 rounded-full bg-juse-teal"></span>
                            Gestión comercial conectada
                        </div>

                        <h1 class="mt-7 text-5xl font-semibold leading-[1.08] tracking-tight sm:text-6xl lg:text-7xl">
                            El control de tu operación,
                            <span class="bg-linear-to-r from-juse-teal to-emerald-500 bg-clip-text text-transparent dark:to-juse-lime">más claro.</span>
                        </h1>

                        <p class="mt-7 max-w-xl text-lg leading-8 text-slate-600 dark:text-slate-300">
                            Organiza valorizaciones, destinatarios y catálogo por empresa. Calcula en PEN o USD y conserva un historial útil para todo el equipo.
                        </p>

                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            <a href="{{ route('filament.admin.auth.login') }}" class="group inline-flex items-center justify-center gap-3 rounded-full bg-juse-teal px-7 py-4 font-bold text-juse-navy shadow-lg shadow-juse-teal/20 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-juse-teal/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-juse-navy focus-visible:ring-offset-2 dark:focus-visible:ring-juse-lime dark:focus-visible:ring-offset-juse-navy">
                                Entrar al sistema
                                <svg aria-hidden="true" class="size-4 transition-transform group-hover:translate-x-1" viewBox="0 0 20 20" fill="none">
                                    <path d="M4.167 10h11.666m0 0-5-5m5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                            <a href="#flujo" class="inline-flex items-center justify-center rounded-full border border-slate-300 px-7 py-4 font-semibold text-slate-700 transition hover:border-juse-teal hover:text-slate-950 dark:border-white/20 dark:text-white dark:hover:border-juse-lime dark:hover:text-juse-lime">
                                Conocer el flujo
                            </a>
                        </div>

                        <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" class="size-4 text-juse-teal" viewBox="0 0 20 20" fill="none">
                                    <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Diseñado para el trabajo diario
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg aria-hidden="true" class="size-4 text-juse-teal" viewBox="0 0 20 20" fill="none">
                                    <path d="M10 2.5 4 5v4.3c0 3.7 2.6 6.8 6 8.2 3.4-1.4 6-4.5 6-8.2V5l-6-2.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                    <path d="m7.5 10 1.7 1.7 3.5-3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Acceso protegido por usuario
                            </span>
                        </div>
                    </div>

                    <div class="relative mx-auto w-full max-w-xl">
                        <div aria-hidden="true" class="juse-float absolute -right-3 top-12 z-20 hidden rounded-2xl border border-white/70 bg-white/90 p-4 shadow-xl shadow-slate-900/10 backdrop-blur-md dark:border-white/10 dark:bg-slate-900/90 sm:block">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-xl bg-juse-lime/30 text-juse-navy dark:bg-juse-lime/15 dark:text-juse-lime">
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none">
                                        <rect x="4" y="8.5" width="12" height="9" rx="2" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M6.5 8.5V6a3.5 3.5 0 0 1 7 0v2.5m-3.5 3v2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    </svg>
                                </span>
                                <span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Protección</span>
                                    <span class="block text-sm font-bold">Bloqueo de 10 días</span>
                                </span>
                            </div>
                        </div>

                        <div class="juse-float relative rounded-[2rem] border border-white/80 bg-white/80 p-3 shadow-2xl shadow-slate-900/10 backdrop-blur-xl dark:border-white/10 dark:bg-slate-900/75 sm:p-5">
                            <div class="rounded-[1.5rem] bg-slate-100/80 p-5 dark:bg-slate-950/60 sm:p-7">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500 dark:text-slate-400">Un flujo ordenado</p>
                                        <h2 class="mt-2 text-xl font-bold tracking-tight sm:text-2xl">Valorización</h2>
                                    </div>
                                    <span class="rounded-full bg-juse-teal/15 px-3 py-1.5 text-xs font-bold text-teal-800 dark:text-juse-lime">JUSE</span>
                                </div>

                                <div class="relative mt-7 grid gap-3">
                                    <div aria-hidden="true" class="absolute bottom-8 left-5 top-8 border-l border-dashed border-slate-300 dark:border-slate-700"></div>

                                    <div class="relative flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-white/10 dark:bg-white/5">
                                        <span class="z-10 grid size-10 shrink-0 place-items-center rounded-xl bg-juse-navy text-sm font-bold text-white dark:bg-juse-teal dark:text-juse-navy">01</span>
                                        <span>
                                            <span class="block text-sm font-bold">Empresa</span>
                                            <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Catálogo y permisos propios</span>
                                        </span>
                                        <svg aria-hidden="true" class="ml-auto size-5 text-juse-teal" viewBox="0 0 20 20" fill="none">
                                            <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>

                                    <div class="relative flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 dark:border-white/10 dark:bg-white/5">
                                        <span class="z-10 grid size-10 shrink-0 place-items-center rounded-xl bg-juse-navy text-sm font-bold text-white dark:bg-juse-teal dark:text-juse-navy">02</span>
                                        <span>
                                            <span class="block text-sm font-bold">Destinatario</span>
                                            <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Selecciona o registra sus datos</span>
                                        </span>
                                        <svg aria-hidden="true" class="ml-auto size-5 text-juse-teal" viewBox="0 0 20 20" fill="none">
                                            <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>

                                    <div class="relative flex items-center gap-4 rounded-2xl border border-juse-teal/30 bg-juse-teal/10 p-4 dark:border-juse-teal/20 dark:bg-juse-teal/10">
                                        <span class="z-10 grid size-10 shrink-0 place-items-center rounded-xl bg-juse-teal text-sm font-bold text-juse-navy">03</span>
                                        <span>
                                            <span class="block text-sm font-bold">Productos</span>
                                            <span class="mt-1 block text-xs text-slate-600 dark:text-slate-300">Precio, cantidad y moneda</span>
                                        </span>
                                        <svg aria-hidden="true" class="ml-auto size-5 text-juse-navy dark:text-juse-lime" viewBox="0 0 20 20" fill="none">
                                            <path d="m7.5 4.5 5.5 5.5-5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                </div>

                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-juse-navy px-5 py-4 text-white dark:bg-white/10">
                                    <span class="text-xs font-medium text-white/70">Cálculos en un solo flujo</span>
                                    <span class="flex items-center gap-2 text-xs font-bold text-juse-lime">
                                        PEN / USD
                                        <span class="size-1 rounded-full bg-white/50"></span>
                                        IGV
                                        <span class="size-1 rounded-full bg-white/50"></span>
                                        Peso
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="juse-float absolute -bottom-6 -left-4 z-20 rounded-2xl border border-white/70 bg-white/90 px-4 py-3 shadow-xl shadow-slate-900/10 backdrop-blur-md [animation-delay:2s] dark:border-white/10 dark:bg-slate-900/90 sm:-left-8">
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 place-items-center rounded-xl bg-juse-coral/15 text-juse-coral">
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none">
                                        <path d="M3 6h13m0 0-3-3m3 3-3 3M17 14H4m0 0 3 3m-3-3 3-3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span class="text-sm font-bold">PEN <span class="font-normal text-slate-400">↔</span> USD</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="flujo" class="scroll-mt-12 border-y border-slate-200/70 bg-white/60 py-20 dark:border-white/10 dark:bg-white/[0.03]">
                    <div class="mx-auto max-w-7xl px-6 lg:px-8">
                        <div class="max-w-2xl">
                            <p class="text-sm font-bold uppercase tracking-[0.16em] text-teal-700 dark:text-juse-lime">Menos pasos, más claridad</p>
                            <h2 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">Lo que necesitas, conectado.</h2>
                            <p class="mt-4 text-base leading-7 text-slate-600 dark:text-slate-300">Una base para trabajar con datos consistentes y dar seguimiento a cada valorización.</p>
                        </div>

                        <div class="mt-10 grid gap-5 md:grid-cols-3">
                            <article class="group rounded-3xl border border-slate-200 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-juse-teal/50 hover:shadow-xl hover:shadow-slate-900/5 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-juse-teal/40">
                                <span class="grid size-12 place-items-center rounded-2xl bg-juse-teal/15 text-teal-800 dark:text-juse-lime">
                                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none">
                                        <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="m4.5 7.8 7.5 4.4 7.5-4.4M12 12.5V21m-4-15.7 8 4.5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <h3 class="mt-5 text-lg font-bold">Catálogo por empresa</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">Productos y precios organizados con acceso según los permisos de cada equipo.</p>
                            </article>

                            <article class="group rounded-3xl border border-slate-200 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-juse-teal/50 hover:shadow-xl hover:shadow-slate-900/5 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-juse-teal/40">
                                <span class="grid size-12 place-items-center rounded-2xl bg-juse-coral/15 text-juse-coral">
                                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none">
                                        <path d="M5 4h14v16H5z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M8 8h8M8 12h3m-3 4h8m-2-5 1.5 1.5L18 10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <h3 class="mt-5 text-lg font-bold">Valorizaciones completas</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">Calcula subtotales, IGV, moneda y peso dentro del mismo flujo de trabajo.</p>
                            </article>

                            <article class="group rounded-3xl border border-slate-200 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-juse-teal/50 hover:shadow-xl hover:shadow-slate-900/5 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-juse-teal/40">
                                <span class="grid size-12 place-items-center rounded-2xl bg-juse-lime/30 text-juse-navy dark:bg-juse-lime/15 dark:text-juse-lime">
                                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none">
                                        <path d="M4 5h16v14H4z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                        <path d="M8 9h8M8 12h5m-5 3h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                        <circle cx="17" cy="12" r="1" fill="currentColor"/>
                                    </svg>
                                </span>
                                <h3 class="mt-5 text-lg font-bold">Historial con contexto</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">Consulta valorizaciones y registra los desbloqueos autorizados con su motivo.</p>
                            </article>
                        </div>
                    </div>
                </section>

                <section class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-8 px-6 py-16 sm:flex-row sm:items-center lg:px-8 lg:py-20">
                    <div>
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-teal-700 dark:text-juse-lime">Empieza desde aquí</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight">Tu siguiente paso, más simple.</h2>
                        <p class="mt-3 max-w-xl text-slate-600 dark:text-slate-300">Ingresa a JUSE para continuar con las herramientas de tu empresa.</p>
                    </div>
                    <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex shrink-0 items-center gap-3 rounded-full bg-juse-teal px-7 py-4 font-bold text-juse-navy transition hover:-translate-y-1 hover:shadow-lg hover:shadow-juse-teal/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-juse-navy focus-visible:ring-offset-2 dark:focus-visible:ring-juse-lime dark:focus-visible:ring-offset-juse-navy">
                        Ir al inicio de sesión
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 20 20" fill="none">
                            <path d="M4.167 10h11.666m0 0-5-5m5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </section>
            </main>

            <footer class="border-t border-slate-200/70 py-6 dark:border-white/10">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-6 text-xs text-slate-500 dark:text-slate-400 sm:flex-row lg:px-8">
                    <span class="font-bold tracking-[0.18em] text-slate-700 dark:text-slate-200">JUSE</span>
                    <span>Gestión clara para el trabajo de cada día.</span>
                </div>
            </footer>
        </div>
    </body>
</html>
