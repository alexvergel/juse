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
    <a class="orbit-skip-link" href="#contenido">Saltar al contenido</a>

    <div class="orbit-shell">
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
                <a href="{{ route('home') }}" class="orbit-access-link orbit-access-link--quiet">Volver al inicio</a>
                <x-theme-toggle />
            </div>
        </header>

        <main id="contenido" class="orbit-registration orbit-registration--pending">
            <section class="orbit-registration__confirmation" role="status">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"></circle>
                    <path d="M12 7v5l3 2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>
                </svg>
                <h1>Solicitud recibida</h1>
                <p>
                    Tu cuenta está pendiente de aprobación. Un administrador revisará tus datos y asignará la empresa y el rol antes de activar el acceso.
                </p>
                @if (session('registration_email'))
                    <p class="orbit-registration__confirmation-email">
                        Tu correo institucional es <strong>{{ session('registration_email') }}</strong>.
                    </p>
                @endif
                <p>No podrás ingresar a ORBIT ni usar sus funciones hasta recibir la activación.</p>
                <a class="orbit-registration__submit" href="{{ route('filament.cotizacion.auth.login') }}">
                    Ir al inicio de sesión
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
