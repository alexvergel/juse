<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Solicita acceso a ORBIT, la plataforma interna de JUSE Consultoría Integral.">
    <meta name="theme-color" content="#071321">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/orbit-mark.svg') }}" sizes="any">
    <title>Solicitar acceso | ORBIT</title>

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

        <main id="contenido" class="orbit-registration">
            <div class="orbit-registration__intro">
                <h1>Solicita tu acceso a ORBIT</h1>
                <p>
                    Registra tus datos. Un administrador verificará tu solicitud y asignará tu empresa y rol antes de habilitar el ingreso.
                </p>
            </div>

            <div class="orbit-registration__layout">
                <form
                    method="POST"
                    action="{{ route('registration.store') }}"
                    class="orbit-registration__form"
                    data-orbit-registration
                    data-suggestions-url="{{ route('registration.suggestions') }}"
                    data-email-domain="{{ $emailDomain }}"
                >
                    @csrf

                    <div class="orbit-registration__form-heading">
                        <h2>Datos del trabajador</h2>
                        <p>Completa la información que se mostrará en el sistema.</p>
                    </div>

                    <div class="orbit-registration__fields">
                        <div class="orbit-registration__field">
                            <label for="first_names">Nombres completos</label>
                            <input
                                id="first_names"
                                name="first_names"
                                type="text"
                                value="{{ old('first_names') }}"
                                maxlength="120"
                                autocomplete="given-name"
                                required
                                data-registration-first-names
                                @class(['is-invalid' => $errors->has('first_names')])
                            >
                            @error('first_names')
                                <span class="orbit-registration__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="orbit-registration__field">
                            <label for="paternal_surname">Apellido paterno</label>
                            <input
                                id="paternal_surname"
                                name="paternal_surname"
                                type="text"
                                value="{{ old('paternal_surname') }}"
                                maxlength="65"
                                autocomplete="family-name"
                                required
                                data-registration-paternal-surname
                                @class(['is-invalid' => $errors->has('paternal_surname')])
                            >
                            @error('paternal_surname')
                                <span class="orbit-registration__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="orbit-registration__field orbit-registration__field--wide">
                            <label for="maternal_surname">Apellido materno <span>(opcional)</span></label>
                            <input
                                id="maternal_surname"
                                name="maternal_surname"
                                type="text"
                                value="{{ old('maternal_surname') }}"
                                maxlength="65"
                                autocomplete="additional-name"
                                data-registration-maternal-surname
                                @class(['is-invalid' => $errors->has('maternal_surname')])
                            >
                            @error('maternal_surname')
                                <span class="orbit-registration__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="orbit-registration__field orbit-registration__field--wide">
                            <label for="username">Usuario <span>8 letras</span></label>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                minlength="8"
                                maxlength="8"
                                pattern="[A-Za-z]{8}"
                                autocapitalize="none"
                                autocomplete="username"
                                spellcheck="false"
                                aria-describedby="username-help{{ $errors->has('username') ? ' username-error' : '' }}"
                                required
                                data-registration-username
                                @class(['is-invalid' => $errors->has('username')])
                            >
                            <span id="username-help" class="orbit-registration__hint">
                                Se genera una sugerencia al escribir tus nombres. Debe tener exactamente 8 letras.
                            </span>
                            @error('username')
                                <span id="username-error" class="orbit-registration__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="orbit-registration__field orbit-registration__field--wide">
                            <label for="email-preview">Correo institucional</label>
                            <input
                                id="email-preview"
                                type="email"
                                value="{{ old('username') ? old('username').'@'.$emailDomain : '' }}"
                                placeholder="{{ 'usuario@'.$emailDomain }}"
                                readonly
                                aria-describedby="email-help"
                                data-registration-email
                            >
                            <span id="email-help" class="orbit-registration__hint">
                                El correo se completa automáticamente con el dominio fijo {{ '@'.$emailDomain }}.
                            </span>
                        </div>

                        <div class="orbit-registration__suggestions orbit-registration__field--wide">
                            <p class="orbit-registration__suggestions-title">Usuarios disponibles</p>
                            <div class="orbit-registration__suggestion-list" data-registration-suggestions></div>
                            <p class="orbit-registration__hint" role="status" aria-live="polite" data-registration-feedback>
                                Escribe tus nombres y apellido paterno para ver sugerencias.
                            </p>
                        </div>

                        <div class="orbit-registration__field">
                            <label for="password">Contraseña</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                                @class(['is-invalid' => $errors->has('password')])
                            >
                            @error('password')
                                <span class="orbit-registration__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="orbit-registration__field">
                            <label for="password_confirmation">Confirmar contraseña</label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >
                        </div>
                    </div>

                    <button class="orbit-registration__submit" type="submit" data-registration-submit>
                        Enviar solicitud
                    </button>
                    <p class="orbit-registration__form-note">
                        No podrás ingresar hasta que un administrador active tu cuenta y te asigne un rol.
                    </p>
                </form>

                <aside class="orbit-registration__aside" aria-labelledby="registration-steps-title">
                    <h2 id="registration-steps-title">Qué sucede después</h2>
                    <p>El registro no habilita el acceso automáticamente.</p>
                    <ol>
                        <li>
                            <span>Revisión</span>
                            <p>Un administrador recibe tu solicitud y verifica tus datos.</p>
                        </li>
                        <li>
                            <span>Asignación</span>
                            <p>Se eligen la empresa y el rol con los permisos que necesitas.</p>
                        </li>
                        <li>
                            <span>Activación</span>
                            <p>Cuando tu cuenta esté activa, podrás ingresar con tu usuario o correo.</p>
                        </li>
                    </ol>
                </aside>
            </div>

            <p class="orbit-registration__login">
                ¿Ya tienes acceso?
                <a href="{{ route('filament.cotizacion.auth.login') }}">Inicia sesión</a>
            </p>
        </main>
    </div>

    <span class="orbit-cursor" data-orbit-cursor aria-hidden="true">
        <span class="orbit-cursor__ring"></span>
        <span class="orbit-cursor__dot"></span>
    </span>
</body>
</html>
