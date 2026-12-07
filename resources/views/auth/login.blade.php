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

        <main id="contenido" class="orbit-registration orbit-auth orbit-auth-page">
            <form method="POST" action="{{ route('login.store') }}" class="orbit-registration__form orbit-auth__form">
                @csrf

                <div class="orbit-registration__intro">
                    <h1>Iniciar sesión <span class="orbit-auth__title-brand">en ORBIT</span></h1>
                    <p>Ingresa tus credenciales para continuar.</p>
                    <p class="orbit-auth__role-note">Tu espacio de trabajo se abrirá según tu rol.</p>
                    @if ($errors->has('auth'))
                        <div id="auth-error" class="orbit-registration__error orbit-auth__form-error" role="alert">
                            {{ $errors->first('auth') }}
                        </div>
                    @endif
                </div>

                <div class="orbit-registration__fields">
                    <div class="orbit-registration__field orbit-registration__field--wide orbit-auth__field--floating">
                        <div class="orbit-auth__field-control">
                            <span class="orbit-auth__field-icon" aria-hidden="true">
                                <x-filament::icon icon="heroicon-o-user" />
                            </span>
                            <span class="orbit-auth__field-divider" aria-hidden="true"></span>
                            <input
                                id="identity"
                                name="identity"
                                type="text"
                                placeholder=" "
                                value="{{ old('identity') }}"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                @if ($errors->has('identity')) aria-describedby="identity-error" @endif
                                required
                                @class(['is-invalid' => $errors->has('identity')])
                            >
                            <label for="identity">Usuario <span class="orbit-auth__required" aria-hidden="true">*</span></label>
                        </div>
                        @error('identity')
                            <span id="identity-error" class="orbit-registration__error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="orbit-registration__field orbit-registration__field--wide orbit-auth__field--floating orbit-auth__field--password">
                        <div class="orbit-auth__field-control">
                            <span class="orbit-auth__field-icon" aria-hidden="true">
                                <x-filament::icon icon="heroicon-o-key" />
                            </span>
                            <span class="orbit-auth__field-divider" aria-hidden="true"></span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder=" "
                                autocomplete="current-password"
                                @if ($errors->has('password')) aria-describedby="password-error" @endif
                                required
                            >
                            <label for="password">Contraseña <span class="orbit-auth__required" aria-hidden="true">*</span></label>
                            <button
                                class="orbit-auth__password-toggle"
                                type="button"
                                aria-label="Mostrar contraseña"
                                aria-controls="password"
                                aria-pressed="false"
                                data-password-toggle
                            >
                                <span data-password-icon="show" aria-hidden="true">
                                    <x-filament::icon icon="heroicon-o-eye" />
                                </span>
                                <span data-password-icon="hide" aria-hidden="true" hidden>
                                    <x-filament::icon icon="heroicon-o-eye-slash" />
                                </span>
                            </button>
                        </div>
                        @error('password')
                            <span id="password-error" class="orbit-registration__error">{{ $message }}</span>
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
