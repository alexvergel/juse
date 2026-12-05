<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071321">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/orbit-mark.svg') }}" sizes="any">
    <title>Solicitud recibida | ORBIT</title>

    @include('components.theme-bootstrap')

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
    <div class="orbit-shell">
        <canvas class="orbit-starfield" data-orbit-starfield aria-hidden="true"></canvas>

        <main id="contenido" class="orbit-registration orbit-registration--pending">
            <section
                class="orbit-registration__confirmation"
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="registration-confirmation-title"
                aria-describedby="registration-confirmation-message"
                tabindex="-1"
                autofocus
            >
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"></circle>
                    <path d="M12 7v5l3 2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                </svg>
                <h1 id="registration-confirmation-title">Solicitud enviada</h1>
                <p id="registration-confirmation-message">
                    Tu solicitud fue recibida. Espera a que un administrador active tu usuario antes de iniciar sesión.
                </p>
                @if (session('registration_email'))
                    <p class="orbit-registration__confirmation-email">
                        Tu correo institucional es <strong>{{ session('registration_email') }}</strong>.
                    </p>
                @endif
                <a class="orbit-registration__submit" href="{{ route('home') }}">
                    Volver a ORBIT
                </a>
            </section>
        </main>
    </div>

    <span class="orbit-cursor" data-orbit-cursor aria-hidden="true">
        <span class="orbit-cursor__ring"></span>
        <span class="orbit-cursor__dot"></span>
    </span>
</body>
</html>
