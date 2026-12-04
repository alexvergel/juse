<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ORBIT reúne en un mismo entorno de trabajo a las áreas de JUSE Consultoría Integral.">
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
    <div class="mx-3 my-3 flex min-h-[calc(100svh-1.5rem)] flex-col border border-slate-400 bg-white px-4 py-9 sm:px-8 sm:py-12 dark:border-slate-700 dark:bg-slate-900">
        <header class="relative mx-auto w-full max-w-5xl text-center">
            <h1 class="text-4xl font-black leading-none tracking-[-0.06em] sm:text-5xl">ORBIT</h1>
            <p class="mt-2 text-base text-slate-700 sm:text-lg dark:text-slate-300">JUSE Consultoría Integral</p>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Todas las áreas de JUSE, en un mismo entorno de trabajo.</p>

            <button
                type="button"
                data-theme-toggle
                aria-label="Cambiar tema"
                aria-pressed="false"
                class="absolute right-0 top-0 grid size-10 place-items-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
            >
                <svg data-theme-icon="sun" aria-hidden="true" class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
                </svg>
                <svg data-theme-icon="moon" aria-hidden="true" class="hidden size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
                    <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"></path>
                </svg>
            </button>
        </header>

        <main class="mx-auto flex w-full max-w-4xl flex-1 items-center py-10 sm:py-12">
            <section aria-label="Espacios de trabajo de ORBIT" class="w-full">
                <div class="grid grid-cols-2 gap-4 sm:gap-5 lg:grid-cols-4">
                    <a
                        href="{{ route('filament.cotizacion.auth.login') }}"
                        class="group flex aspect-[1.16/1] items-center justify-center rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-4 dark:focus-visible:ring-offset-slate-900"
                    >
                        <span aria-hidden="true" class="relative grid size-32 place-items-center rounded-full bg-blue-100 transition-colors group-hover:bg-blue-200 sm:size-36 lg:size-40 dark:bg-blue-950 dark:group-hover:bg-blue-900">
                            <span class="absolute inset-x-0 top-1/2 h-[32%] -translate-y-1/2 rounded-[50%] bg-blue-500 transition-colors group-hover:bg-blue-600 dark:bg-blue-500 dark:group-hover:bg-blue-400"></span>
                            <span class="relative z-10 px-2 text-center text-[0.7rem] font-extrabold uppercase tracking-wide text-slate-950 dark:text-white">Cotización</span>
                        </span>
                    </a>

                    @for ($space = 0; $space < 7; $space++)
                        <div class="flex aspect-[1.16/1] items-center justify-center border border-slate-400 bg-white px-2 text-center dark:border-slate-600 dark:bg-slate-900">
                            <span class="text-base font-medium text-slate-700 sm:text-lg dark:text-slate-300">Próximamente</span>
                        </div>
                    @endfor
                </div>
            </section>
        </main>
    </div>
</body>
</html>
