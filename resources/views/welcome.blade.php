<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ORBIT es el portal central de JUSE para conectar las herramientas, los procesos y las áreas de trabajo de la empresa.">
    <meta name="theme-color" content="#f8fafc">
    <title>ORBIT | Ecosistema de trabajo JUSE</title>

    <script>
        const savedTheme = localStorage.getItem('orbit-theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
            document.documentElement.classList.add('dark');
        }
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -left-48 -top-56 size-[34rem] rounded-full bg-cyan-300/15 blur-3xl dark:bg-cyan-400/10"></div>
        <div class="absolute -right-52 top-[28rem] size-[34rem] rounded-full bg-sky-300/15 blur-3xl dark:bg-sky-400/10"></div>
    </div>

    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/85">
        <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between gap-5 px-5 sm:px-8">
            <a href="{{ route('home') }}" aria-label="ORBIT, inicio" class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/juse-logo.png') }}" alt="JUSE Consultoría Integral" width="151" height="48" fetchpriority="high" class="h-10 w-auto">
                <span aria-hidden="true" class="hidden h-8 w-px bg-slate-200 sm:block dark:bg-slate-700"></span>
                <span class="hidden text-sm font-bold tracking-[0.2em] text-slate-500 sm:block dark:text-slate-400">ORBIT</span>
            </a>

            <nav aria-label="Navegación principal" class="flex items-center gap-2 sm:gap-5">
                <a href="#modulos" class="hidden text-sm font-medium text-slate-600 transition hover:text-cyan-700 sm:inline dark:text-slate-300 dark:hover:text-cyan-300">Módulos</a>
                <a href="#ecosistema" class="hidden text-sm font-medium text-slate-600 transition hover:text-cyan-700 md:inline dark:text-slate-300 dark:hover:text-cyan-300">El ecosistema</a>
                <button
                    type="button"
                    data-theme-toggle
                    aria-label="Cambiar tema"
                    aria-pressed="false"
                    class="grid size-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-cyan-300 hover:text-cyan-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-cyan-500 dark:hover:text-cyan-300"
                >
                    <svg data-theme-icon="sun" aria-hidden="true" class="size-[1.125rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                    </svg>
                    <svg data-theme-icon="moon" aria-hidden="true" class="hidden size-[1.125rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                        <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"></path>
                    </svg>
                </button>
                <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-600 focus-visible:ring-offset-2 dark:bg-cyan-400 dark:text-slate-950 dark:hover:bg-cyan-300">
                    Ingresar
                    <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="M5 12h14m-6-6 6 6-6 6"></path>
                    </svg>
                </a>
            </nav>
        </div>
    </header>

    <main>
        <section class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16 lg:py-24">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2.5 rounded-full border border-cyan-700/15 bg-white/80 px-3.5 py-2 text-[0.68rem] font-bold uppercase tracking-[0.16em] text-slate-600 shadow-sm dark:border-cyan-300/15 dark:bg-slate-900/80 dark:text-slate-300">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex size-full animate-ping rounded-full bg-cyan-500 opacity-40 motion-reduce:animate-none"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-cyan-600 dark:bg-cyan-300"></span>
                    </span>
                    Plataforma de trabajo JUSE
                </div>

                <h1 class="mt-7 max-w-xl text-5xl font-semibold leading-[1.04] tracking-tight sm:text-6xl lg:text-[4.25rem]">
                    Un punto de entrada.
                    <span class="mt-2 block text-cyan-700 dark:text-cyan-300">Todo conectado.</span>
                </h1>

                <p class="mt-6 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                    ORBIT reúne los espacios de trabajo de JUSE en un solo portal. Cada equipo accede a sus procesos y herramientas con permisos definidos para su función.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="#modulos" class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-cyan-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-cyan-700/15 transition hover:-translate-y-0.5 hover:bg-cyan-700 hover:shadow-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-700 focus-visible:ring-offset-2 dark:bg-cyan-400 dark:text-slate-950 dark:hover:bg-cyan-300">
                        Explorar espacios
                        <svg aria-hidden="true" class="size-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                            <path d="M5 12h14m-6-6 6 6-6 6"></path>
                        </svg>
                    </a>
                    <a href="{{ route('filament.admin.auth.login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white/70 px-5 py-3.5 text-sm font-semibold text-slate-700 transition hover:border-cyan-600/50 hover:text-cyan-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-700 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900/70 dark:text-slate-200 dark:hover:border-cyan-400 dark:hover:text-cyan-300">
                        Acceder a ORBIT
                    </a>
                </div>

                <div class="mt-9 flex flex-wrap gap-x-6 gap-y-3 text-xs font-medium text-slate-500 dark:text-slate-400">
                    <span class="inline-flex items-center gap-2">
                        <svg aria-hidden="true" class="size-4 text-cyan-700 dark:text-cyan-300" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 20 20">
                            <path d="m4 10 4 4 8-8"></path>
                        </svg>
                        Accesos por rol
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg aria-hidden="true" class="size-4 text-cyan-700 dark:text-cyan-300" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 20 20">
                            <rect x="3" y="3" width="5" height="5" rx="1"></rect>
                            <rect x="12" y="3" width="5" height="5" rx="1"></rect>
                            <rect x="3" y="12" width="5" height="5" rx="1"></rect>
                            <rect x="12" y="12" width="5" height="5" rx="1"></rect>
                        </svg>
                        Espacios modulares
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <svg aria-hidden="true" class="size-4 text-cyan-700 dark:text-cyan-300" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 20 20">
                            <path d="M10 2.5 4 5v4.3c0 3.7 2.6 6.8 6 8.2 3.4-1.4 6-4.5 6-8.2V5l-6-2.5Z"></path>
                            <path d="m7.5 10 1.7 1.7 3.5-3.5"></path>
                        </svg>
                        Datos con contexto
                    </span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[42rem]">
                <div aria-hidden="true" class="orbit-blueprint absolute -inset-5 rounded-[2rem] opacity-70 [mask-image:radial-gradient(ellipse_at_center,black,transparent_72%)]"></div>
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_30px_90px_-40px_rgba(15,23,42,0.35)] dark:border-slate-800 dark:bg-slate-900 dark:shadow-black/40">
                    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3.5 sm:px-5 dark:border-slate-800">
                        <div class="flex items-center gap-2.5">
                            <span class="grid size-8 place-items-center rounded-lg bg-cyan-600 text-white dark:bg-cyan-400 dark:text-slate-950">
                                <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.8.2l-.2.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.5-1.1H10l-2.9-1.7.1-.2a1.7 1.7 0 0 0-.2-1.8l-.1-.2v-3.4l.2-.1a1.7 1.7 0 0 0 1.1-1.5V9.7L10 6.8l.2.1a1.7 1.7 0 0 0 1.8-.2l.2-.1h3.4l.1.2a1.7 1.7 0 0 0 1.5 1.1h.2l2.9 1.7-.1.2a1.7 1.7 0 0 0 .2 1.8l.1.2v3.4l-.2.1a1.7 1.7 0 0 0-.9 1.7Z" transform="translate(-1 -1) scale(1.08)"></path>
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold tracking-wide text-slate-900 dark:text-white">ORBIT <span class="font-medium text-slate-400">/ Panel central</span></p>
                                <p class="mt-0.5 text-[0.65rem] text-slate-500 dark:text-slate-400">Áreas y herramientas de trabajo</p>
                            </div>
                        </div>
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[0.6rem] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">Vista del portal</span>
                    </div>

                    <div class="grid min-h-[21rem] grid-cols-[7.25rem_1fr] sm:grid-cols-[9.5rem_1fr]">
                        <aside aria-label="Ejemplo de navegación ORBIT" class="border-r border-slate-200 bg-slate-50/80 p-2.5 sm:p-3 dark:border-slate-800 dark:bg-slate-950/60">
                            <p class="px-2 pb-2 pt-1 text-[0.55rem] font-bold uppercase tracking-[0.14em] text-slate-400">Espacios</p>
                            <div class="grid gap-1">
                                <div class="flex items-center gap-2 rounded-lg bg-cyan-600 px-2 py-2 text-[0.63rem] font-semibold text-white dark:bg-cyan-400 dark:text-slate-950">
                                    <svg aria-hidden="true" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 20 20">
                                        <rect x="2.5" y="2.5" width="6" height="6" rx="1"></rect><rect x="11.5" y="2.5" width="6" height="6" rx="1"></rect><rect x="2.5" y="11.5" width="6" height="6" rx="1"></rect><rect x="11.5" y="11.5" width="6" height="6" rx="1"></rect>
                                    </svg>
                                    <span class="truncate">Resumen</span>
                                </div>
                                <div class="flex items-center gap-2 rounded-lg px-2 py-2 text-[0.63rem] font-medium text-slate-500 dark:text-slate-400">
                                    <svg aria-hidden="true" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 20 20">
                                        <path d="M3 5.5h14v11H3zM6 3.5v4m8-4v4M3 9h14"></path>
                                    </svg>
                                    <span class="truncate">Comercial</span>
                                </div>
                                <div class="flex items-center gap-2 rounded-lg px-2 py-2 text-[0.63rem] font-medium text-slate-500 dark:text-slate-400">
                                    <svg aria-hidden="true" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 20 20">
                                        <rect x="2.5" y="3.5" width="15" height="12" rx="1.5"></rect><path d="M6 17h8m-4-1.5V17"></path>
                                    </svg>
                                    <span class="truncate">Inventario</span>
                                </div>
                                <div class="flex items-center gap-2 rounded-lg px-2 py-2 text-[0.63rem] font-medium text-slate-500 dark:text-slate-400">
                                    <svg aria-hidden="true" class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 20 20">
                                        <circle cx="10" cy="6" r="3"></circle><path d="M3.5 17a6.5 6.5 0 0 1 13 0"></path>
                                    </svg>
                                    <span class="truncate">Accesos</span>
                                </div>
                            </div>
                            <div class="mt-5 border-t border-slate-200 pt-3 dark:border-slate-800">
                                <p class="px-2 text-[0.55rem] font-bold uppercase tracking-[0.14em] text-slate-400">Tu equipo</p>
                                <div class="mt-2 flex items-center gap-2 px-2">
                                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-slate-200 text-[0.55rem] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">JU</span>
                                    <span class="truncate text-[0.6rem] font-medium text-slate-600 dark:text-slate-300">Acceso por usuario</span>
                                </div>
                            </div>
                        </aside>

                        <div class="min-w-0 p-3.5 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-[0.6rem] font-semibold uppercase tracking-[0.14em] text-cyan-700 dark:text-cyan-300">Centro de operaciones</p>
                                    <h2 class="mt-1 text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-white">Todo empieza aquí</h2>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-1 text-[0.58rem] font-semibold text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Módulos por permisos
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                <div class="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-slate-800 dark:bg-slate-900">
                                    <p class="text-[0.58rem] text-slate-500 dark:text-slate-400">Comercial</p>
                                    <p class="mt-1 text-[0.7rem] font-bold text-slate-800 dark:text-slate-100">Valorizaciones</p>
                                    <span class="mt-2 inline-flex items-center gap-1 text-[0.55rem] font-semibold text-emerald-700 dark:text-emerald-300"><span class="size-1 rounded-full bg-emerald-500"></span>Disponible</span>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white p-2.5 dark:border-slate-800 dark:bg-slate-900">
                                    <p class="text-[0.58rem] text-slate-500 dark:text-slate-400">Tecnología</p>
                                    <p class="mt-1 text-[0.7rem] font-bold text-slate-800 dark:text-slate-100">Inventario</p>
                                    <span class="mt-2 inline-flex items-center gap-1 text-[0.55rem] font-semibold text-amber-700 dark:text-amber-300"><span class="size-1 rounded-full bg-amber-500"></span>Por integrar</span>
                                </div>
                                <div class="col-span-2 rounded-xl border border-slate-200 bg-white p-2.5 sm:col-span-1 dark:border-slate-800 dark:bg-slate-900">
                                    <p class="text-[0.58rem] text-slate-500 dark:text-slate-400">Administración</p>
                                    <p class="mt-1 text-[0.7rem] font-bold text-slate-800 dark:text-slate-100">Usuarios y roles</p>
                                    <span class="mt-2 inline-flex items-center gap-1 text-[0.55rem] font-semibold text-cyan-800 dark:text-cyan-300"><span class="size-1 rounded-full bg-cyan-500"></span>Control central</span>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-2 sm:grid-cols-[1.15fr_0.85fr]">
                                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-950/60">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[0.62rem] font-semibold text-slate-700 dark:text-slate-200">Procesos conectados</p>
                                        <span class="text-[0.53rem] text-slate-400">Vista de ejemplo</span>
                                    </div>
                                    <div class="mt-3 flex h-12 items-end gap-1.5" aria-hidden="true">
                                        <span class="h-[35%] flex-1 rounded-t bg-cyan-200 dark:bg-cyan-900"></span>
                                        <span class="h-[58%] flex-1 rounded-t bg-cyan-300 dark:bg-cyan-800"></span>
                                        <span class="h-[46%] flex-1 rounded-t bg-cyan-200 dark:bg-cyan-900"></span>
                                        <span class="h-[75%] flex-1 rounded-t bg-cyan-500 dark:bg-cyan-600"></span>
                                        <span class="h-[62%] flex-1 rounded-t bg-cyan-300 dark:bg-cyan-800"></span>
                                        <span class="h-[92%] flex-1 rounded-t bg-cyan-600 dark:bg-cyan-400"></span>
                                        <span class="h-[70%] flex-1 rounded-t bg-cyan-300 dark:bg-cyan-800"></span>
                                        <span class="h-[82%] flex-1 rounded-t bg-cyan-500 dark:bg-cyan-600"></span>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-[0.52rem] text-slate-400"><span>Accesos según rol</span><span>Información por área</span></div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-950/60">
                                    <p class="text-[0.62rem] font-semibold text-slate-700 dark:text-slate-200">Inventario tecnológico</p>
                                    <div class="mt-3 grid gap-2">
                                        <div class="flex items-center gap-2 rounded-lg bg-white px-2 py-1.5 dark:bg-slate-900">
                                            <span class="grid size-6 place-items-center rounded-md bg-cyan-50 text-cyan-700 dark:bg-cyan-400/10 dark:text-cyan-300">
                                                <svg aria-hidden="true" class="size-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 20 20"><rect x="3" y="3" width="5" height="5"></rect><rect x="12" y="3" width="5" height="5"></rect><rect x="3" y="12" width="5" height="5"></rect><path d="M12 12h2v2h-2zm3 0h2m-5 5h5m-2-3v3"></path></svg>
                                            </span>
                                            <span class="text-[0.58rem] font-medium text-slate-600 dark:text-slate-300">Identificación QR</span>
                                        </div>
                                        <div class="flex items-center gap-2 rounded-lg bg-white px-2 py-1.5 dark:bg-slate-900">
                                            <span class="grid size-6 place-items-center rounded-md bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300">
                                                <svg aria-hidden="true" class="size-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 20 20"><rect x="2.5" y="4" width="15" height="12" rx="1.5"></rect><path d="M6 7h8M6 10h5m-5 3h8"></path></svg>
                                            </span>
                                            <span class="text-[0.58rem] font-medium text-slate-600 dark:text-slate-300">Asignaciones y mantenimiento</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-4 py-2.5 text-[0.58rem] text-slate-500 sm:px-5 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400">
                        <span>Un portal. Herramientas para cada equipo.</span>
                        <span class="font-semibold tracking-[0.14em]">JUSE · ORBIT</span>
                    </div>
                </div>
            </div>
        </section>

        <section id="modulos" class="scroll-mt-24 border-y border-slate-200/80 bg-white/65 py-16 sm:py-20 dark:border-slate-800 dark:bg-slate-900/35">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-[0.17em] text-cyan-800 dark:text-cyan-300">Espacios de trabajo</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Entra al área que necesitas.</h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base dark:text-slate-300">ORBIT crecerá por módulos. Aquí se muestran las herramientas actuales y las que están consideradas para conectar.</p>
                    </div>
                    <div class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                        <svg aria-hidden="true" class="size-4 text-cyan-700 dark:text-cyan-300" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 20 20">
                            <circle cx="10" cy="10" r="7"></circle><path d="M10 6v4l2.5 1.5"></path>
                        </svg>
                        Acceso de acuerdo con tu perfil
                    </div>
                </div>

                <div class="mt-9 grid gap-5 lg:grid-cols-3">
                    <article class="orbit-module-card group relative flex min-h-72 flex-col overflow-hidden rounded-2xl border border-cyan-700/20 bg-white p-6 shadow-sm dark:border-cyan-400/20 dark:bg-slate-900">
                        <div aria-hidden="true" class="absolute -right-12 -top-16 size-40 rounded-full bg-cyan-500/10 blur-2xl transition group-hover:bg-cyan-500/15"></div>
                        <div class="relative flex items-start justify-between gap-3">
                            <span class="grid size-12 place-items-center rounded-xl bg-cyan-50 text-cyan-800 dark:bg-cyan-400/10 dark:text-cyan-300">
                                <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path d="M4 5h16v14H4z"></path><path d="M8 9h8M8 12h4m-4 4h8m-2-5 1.5 1.5L18 10"></path>
                                </svg>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[0.65rem] font-semibold text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                Disponible
                            </span>
                        </div>
                        <p class="relative mt-5 text-xs font-semibold uppercase tracking-[0.14em] text-cyan-800 dark:text-cyan-300">Comercial</p>
                        <h3 class="relative mt-1 text-xl font-bold tracking-tight">Valorizaciones y cotizaciones</h3>
                        <p class="relative mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">Consulta catálogos y destinatarios, calcula en PEN o USD y prepara cotizaciones desde una valorización guardada.</p>
                        <div class="relative mt-4 flex flex-wrap gap-2">
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Catálogo</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">IGV y moneda</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">PDF y Excel</span>
                        </div>
                        <a href="{{ route('filament.admin.auth.login') }}" class="relative mt-auto inline-flex items-center gap-2 pt-6 text-sm font-bold text-cyan-800 transition group-hover:gap-3 dark:text-cyan-300">
                            Entrar al módulo
                            <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
                        </a>
                    </article>

                    <article class="orbit-module-card group relative flex min-h-72 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="relative flex items-start justify-between gap-3">
                            <span class="grid size-12 place-items-center rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                                    <rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 21h8m-4-4v4M7 8h4v4H7zm7 0h3m-3 3h3"></path>
                                </svg>
                            </span>
                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[0.65rem] font-semibold text-amber-800 dark:bg-amber-400/10 dark:text-amber-300">Por integrar</span>
                        </div>
                        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">Tecnología</p>
                        <h3 class="mt-1 text-xl font-bold tracking-tight">Inventario tecnológico</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">El sistema de inventario contempla registro de equipos, mapa de almacén con búsqueda, asignaciones a personas o estaciones, mantenimiento preventivo y análisis.</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Etiquetas QR</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Mapa y búsqueda</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Mantenimiento</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Reportes configurables</span>
                        </div>
                        <p class="mt-auto pt-6 text-xs leading-5 text-slate-500 dark:text-slate-400">Se muestra como referencia; aún no está conectado a este portal.</p>
                    </article>

                    <article class="orbit-module-card group relative flex min-h-72 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="relative flex items-start justify-between gap-3">
                            <span class="grid size-12 place-items-center rounded-xl bg-sky-50 text-sky-800 dark:bg-sky-400/10 dark:text-sky-300">
                                <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                                    <circle cx="9" cy="8" r="3"></circle><path d="M3 20v-1a6 6 0 0 1 12 0v1m2-14a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 4.5V20"></path>
                                </svg>
                            </span>
                            <span class="rounded-full bg-cyan-50 px-2.5 py-1 text-[0.65rem] font-semibold text-cyan-800 dark:bg-cyan-400/10 dark:text-cyan-300">Acceso central</span>
                        </div>
                        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.14em] text-sky-800 dark:text-sky-300">Administración</p>
                        <h3 class="mt-1 text-xl font-bold tracking-tight">Empresas, usuarios y permisos</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">La administración define qué empresas y herramientas puede ver cada usuario. Los permisos se aplican dentro de los módulos.</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Usuarios</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Empresas</span>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[0.65rem] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Roles</span>
                        </div>
                        <a href="{{ route('filament.admin.auth.login') }}" class="relative mt-auto inline-flex items-center gap-2 pt-6 text-sm font-bold text-sky-800 transition group-hover:gap-3 dark:text-sky-300">
                            Ingresar según mi perfil
                            <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
                        </a>
                    </article>
                </div>
            </div>
        </section>

        <section id="ecosistema" class="scroll-mt-24 mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-[0.85fr_1.15fr] lg:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.17em] text-cyan-800 dark:text-cyan-300">Una plataforma, varios caminos</p>
                <h2 class="mt-3 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">Empieza unido. Separa solo cuando tenga sentido.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-600 sm:text-base dark:text-slate-300">La recomendación es iniciar con módulos dentro de una misma plataforma. Si un proceso necesita despliegue independiente, podrá pasar a su propio subdominio conectado mediante autenticación y APIs.</p>
                <a href="{{ route('filament.admin.auth.login') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-cyan-800 transition hover:gap-3 dark:text-cyan-300">
                    Ingresar al espacio disponible
                    <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
                </a>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid size-9 place-items-center rounded-lg bg-cyan-50 text-cyan-800 dark:bg-cyan-400/10 dark:text-cyan-300">
                        <svg aria-hidden="true" class="size-[1.125rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 20 20"><rect x="2.5" y="3.5" width="15" height="13" rx="2"></rect><path d="M6 7.5h8m-8 3h5m-5 3h8"></path></svg>
                    </span>
                    <h3 class="mt-4 text-sm font-bold">Un portal reconocible</h3>
                    <p class="mt-1.5 text-xs leading-5 text-slate-500 dark:text-slate-400">Un punto común para descubrir los espacios e ingresar con tu cuenta de usuario.</p>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid size-9 place-items-center rounded-lg bg-sky-50 text-sky-800 dark:bg-sky-400/10 dark:text-sky-300">
                        <svg aria-hidden="true" class="size-[1.125rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 20 20"><circle cx="10" cy="10" r="7"></circle><circle cx="10" cy="10" r="3"></circle><path d="M10 3V1.5m7.5 8.5H19"></path></svg>
                    </span>
                    <h3 class="mt-4 text-sm font-bold">Módulos por etapas</h3>
                    <p class="mt-1.5 text-xs leading-5 text-slate-500 dark:text-slate-400">Cada proceso crece según sus necesidades, sin presentar como listo lo que aún no está conectado.</p>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <span class="grid size-9 place-items-center rounded-lg bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <svg aria-hidden="true" class="size-[1.125rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 20 20"><path d="M10 2.5 4 5v4.3c0 3.7 2.6 6.8 6 8.2 3.4-1.4 6-4.5 6-8.2V5l-6-2.5Z"></path><path d="m7.5 10 1.7 1.7 3.5-3.5"></path></svg>
                    </span>
                    <h3 class="mt-4 text-sm font-bold">Permisos centralizados</h3>
                    <p class="mt-1.5 text-xs leading-5 text-slate-500 dark:text-slate-400">La navegación y los datos respetan la empresa y las funciones autorizadas.</p>
                </article>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 dark:text-slate-400">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/juse-logo.png') }}" alt="" width="94" height="30" loading="lazy" class="h-7 w-auto">
                <span class="text-slate-300 dark:text-slate-700">/</span>
                <span class="font-bold tracking-[0.15em]">ORBIT</span>
            </div>
            <span>Un ecosistema de trabajo para JUSE Consultoría Integral.</span>
            <a href="{{ route('filament.admin.auth.login') }}" class="font-semibold text-cyan-800 hover:text-cyan-600 dark:text-cyan-300 dark:hover:text-cyan-200">Acceso al sistema</a>
        </div>
    </footer>
</body>
</html>
