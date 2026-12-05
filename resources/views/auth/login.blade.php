<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Inicia sesión en ORBIT con los accesos asignados a tu usuario.">
    <meta name="theme-color" content="#071321">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/orbit-mark.svg') }}" sizes="any">
    <title>Iniciar sesión | ORBIT</title>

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

        <main id="contenido" class="orbit-registration orbit-auth">
            <div class="orbit-registration__intro">
                <h1>Iniciar sesión en ORBIT</h1>
                <p>ORBIT te dirigirá al espacio de trabajo que corresponde a tu rol y permisos.</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="orbit-registration__form orbit-auth__form">
                @csrf

                <div class="orbit-registration__form-heading">
                    <h2>Acceso a tu cuenta</h2>
                    <p>Ingresa tu usuario o correo institucional.</p>
                </div>

                <div class="orbit-registration__fields">
                    <div class="orbit-registration__field orbit-registration__field--wide">
                        <label for="identity">Usuario o correo</label>
                        <input
                            id="identity"
                            name="identity"
                            type="text"
                            value="{{ old('identity') }}"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            aria-describedby="{{ $errors->has('identity') ? 'identity-error' : 'identity-help' }}"
                            required
                            autofocus
                            @class(['is-invalid' => $errors->has('identity')])
                        >
                        @error('identity')
                            <span id="identity-error" class="orbit-registration__error">{{ $message }}</span>
                        @else
                            <span id="identity-help" class="orbit-registration__hint">El acceso se define según el rol asignado a tu usuario.</span>
                        @enderror
                    </div>

                    <div class="orbit-registration__field orbit-registration__field--wide">
                        <label for="password">Contraseña</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <span class="orbit-registration__error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <button class="orbit-registration__submit" type="submit">Ingresar</button>
            </form>
        </main>
    </div>

    <span class="orbit-cursor" data-orbit-cursor aria-hidden="true">
        <span class="orbit-cursor__ring"></span>
        <span class="orbit-cursor__dot"></span>
    </span>
</body>
</html>
