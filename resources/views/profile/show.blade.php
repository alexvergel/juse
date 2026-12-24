<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Consulta los datos de tu cuenta y personaliza tu perfil en JUNOVA.">
    <meta name="theme-color" content="#071321">
    @include('components.favicon-links')
    <title>Mi perfil | JUNOVA</title>

    @include('components.theme-bootstrap')

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased">
    <a class="junova-skip-link" href="#contenido">Saltar al contenido</a>

    <div class="junova-grid-background junova-profile-page">
        <x-junova-header :user="$user" />

        <main id="contenido" class="junova-profile-main">
            <header class="junova-profile-heading">
                <h1>Mi perfil</h1>
                <p>Personaliza cómo aparece tu cuenta en JUNOVA.</p>
            </header>

            @if ($errors->any())
                <div id="profile-errors" class="junova-profile-alert junova-profile-alert--error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('status'))
                <div class="junova-profile-alert junova-profile-alert--success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <div class="junova-profile-grid">
                <section class="junova-profile-card" aria-labelledby="profile-customization-title">
                    <div class="junova-profile-card__heading">
                        <h2 id="profile-customization-title">Personalización</h2>
                        <p>El apodo y el avatar aparecen en tus espacios de trabajo.</p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('profile.update') }}"
                        class="junova-profile-form"
                    >
                        @csrf
                        @method('PUT')

                        @php($selectedAvatar = $user->getAvatarOption())
                        @php($selectedAvatarPalette = $selectedAvatar['palette'] ?? [])
                        <div
                            class="junova-profile-preview"
                            data-avatar-preview-card
                            @if ($selectedAvatarPalette)
                                data-has-avatar="true"
                                style="--profile-avatar-color-primary: {{ $selectedAvatarPalette[0] }}; --profile-avatar-color-secondary: {{ $selectedAvatarPalette[1] ?? $selectedAvatarPalette[0] }};"
                            @endif
                        >
                            <div class="junova-profile-avatar" data-avatar-preview aria-hidden="true">
                                @if ($user->getFilamentAvatarUrl())
                                    <img src="{{ $user->getFilamentAvatarUrl() }}" alt="">
                                @else
                                    <span>{{ mb_strtoupper(mb_substr($user->getFilamentName(), 0, 1)) }}</span>
                                @endif
                            </div>
                            <span class="junova-profile-preview__name">{{ $user->getFilamentName() }}</span>
                        </div>

                        <div class="junova-profile-field">
                            <label for="nickname">Apodo</label>
                            <input
                                id="nickname"
                                name="nickname"
                                type="text"
                                maxlength="40"
                                value="{{ old('nickname', $user->nickname) }}"
                                autocomplete="nickname"
                                @if ($errors->has('nickname'))
                                    aria-invalid="true"
                                    aria-describedby="profile-errors"
                                @endif
                            >
                        </div>

                        <fieldset
                            class="junova-avatar-picker"
                            @if ($errors->has('avatar'))
                                aria-invalid="true"
                                aria-describedby="profile-avatar-help profile-errors"
                            @else
                                aria-describedby="profile-avatar-help"
                            @endif
                        >
                            <legend>Avatar</legend>
                            <p id="profile-avatar-help" class="junova-avatar-picker__help">
                                El recuadro del perfil acompaña los colores del avatar elegido.
                            </p>
                            <div class="junova-avatar-grid" data-avatar-picker>
                                @foreach ($avatars as $slug => $avatar)
                                    @php($avatarImage = asset("images/avatars/{$slug}.svg"))
                                    <label
                                        class="junova-avatar-option"
                                        style="--avatar-option-color: {{ $avatar['palette'][0] }}"
                                    >
                                        <input
                                            class="junova-avatar-option__input"
                                            type="radio"
                                            name="avatar"
                                            value="{{ $slug }}"
                                            data-avatar-color-primary="{{ $avatar['palette'][0] }}"
                                            data-avatar-color-secondary="{{ $avatar['palette'][1] ?? $avatar['palette'][0] }}"
                                            data-avatar-image="{{ $avatarImage }}"
                                            @checked(old('avatar', $selectedAvatarSlug) === $slug)
                                        >
                                        <span class="junova-avatar-option__image">
                                            <img
                                                src="{{ $avatarImage }}"
                                                alt=""
                                                width="52"
                                                height="52"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </span>
                                        <span class="junova-avatar-option__name">{{ $avatar['label'] }}</span>
                                        <span class="junova-avatar-option__palette" aria-hidden="true">
                                            @foreach ($avatar['palette'] as $color)
                                                <span style="--avatar-swatch-color: {{ $color }}"></span>
                                            @endforeach
                                        </span>
                                        <span class="junova-avatar-option__selected" aria-hidden="true">
                                            <svg viewBox="0 0 16 16" fill="none">
                                                <path d="m3.5 8.2 2.8 2.6 6.2-6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"></path>
                                            </svg>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <button class="junova-profile-submit" type="submit">Guardar cambios</button>
                    </form>
                </section>

                <section class="junova-profile-card" aria-labelledby="profile-account-title">
                    <div class="junova-profile-card__heading">
                        <h2 id="profile-account-title">Datos de la cuenta</h2>
                        <p>Los datos oficiales son de solo lectura.</p>
                    </div>

                    <dl class="junova-profile-details">
                        <div>
                            <dt>Nombres</dt>
                            <dd>{{ $user->first_names ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Apellido paterno</dt>
                            <dd>{{ $user->paternal_surname ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Apellido materno</dt>
                            <dd>{{ $user->maternal_surname ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Usuario</dt>
                            <dd>{{ $user->username }}</dd>
                        </div>
                        <div>
                            <dt>Correo electrónico</dt>
                            <dd>{{ $user->email }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </main>

        <footer class="junova-footer">
            <span>© {{ date('Y') }} JUSE Consultoría Integral</span>
            <span>Acceso solo para personal autorizado</span>
        </footer>
    </div>

    <script>
        (() => {
            const avatarPicker = document.querySelector('[data-avatar-picker]');

            if (!(avatarPicker instanceof HTMLElement)) {
                return;
            }

            const avatarPreview = document.querySelector('[data-avatar-preview]');
            const avatarPreviewCard = document.querySelector('[data-avatar-preview-card]');

            avatarPicker.addEventListener('change', (event) => {
                const input = event.target;

                if (!(input instanceof HTMLInputElement) || input.name !== 'avatar' || !input.checked) {
                    return;
                }

                const primaryColor = input.dataset.avatarColorPrimary;
                const secondaryColor = input.dataset.avatarColorSecondary;
                const imageSource = input.dataset.avatarImage;

                if (
                    avatarPreviewCard instanceof HTMLElement
                    && primaryColor
                    && secondaryColor
                ) {
                    avatarPreviewCard.style.setProperty('--profile-avatar-color-primary', primaryColor);
                    avatarPreviewCard.style.setProperty('--profile-avatar-color-secondary', secondaryColor);
                    avatarPreviewCard.dataset.hasAvatar = 'true';
                }

                if (!(avatarPreview instanceof HTMLElement) || !imageSource) {
                    return;
                }

                let image = avatarPreview.querySelector('img');

                if (!(image instanceof HTMLImageElement)) {
                    image = document.createElement('img');
                    image.alt = '';
                    avatarPreview.replaceChildren(image);
                }

                image.src = imageSource;
            });
        })();
    </script>
</body>
</html>
