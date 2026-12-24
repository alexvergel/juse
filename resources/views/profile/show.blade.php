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
                <p>Personaliza tu identidad en JUNOVA y consulta los datos de tu cuenta.</p>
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
                <div class="junova-profile-toast" data-profile-toast role="status" aria-live="polite" aria-atomic="true">
                    <span class="junova-profile-toast__icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="none">
                            <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <p class="junova-profile-toast__message">{{ session('status') }}</p>
                    <button class="junova-profile-toast__dismiss" type="button" data-profile-toast-dismiss aria-label="Cerrar notificación">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m6 6 8 8m0-8-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            @endif

            <div class="junova-profile-grid">
                <section class="junova-profile-card" aria-labelledby="profile-customization-title">
                    <div class="junova-profile-card__heading">
                        <h2 id="profile-customization-title">Personalización</h2>
                        <p>Así te verán tus compañeros en los espacios de trabajo.</p>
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
                        @php($avatarSelection = old('avatar', $selectedAvatarSlug))
                        @php($hasAvatarSelection = is_string($avatarSelection) && array_key_exists($avatarSelection, $avatars))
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
                            <div class="junova-profile-preview__identity">
                                <span class="junova-profile-preview__name" data-display-name data-default="{{ $user->name ?: $user->username }}">{{ $user->getFilamentName() }}</span>
                                <span>{{ '@'.$user->username }}</span>
                            </div>
                            <div class="junova-profile-field">
                                <label for="nickname">Apodo</label>
                                <input
                                    id="nickname"
                                    name="nickname"
                                    type="text"
                                    maxlength="40"
                                    placeholder="Tu apodo"
                                    value="{{ old('nickname', $user->nickname) }}"
                                    autocomplete="nickname"
                                    @if ($errors->has('nickname'))
                                        aria-invalid="true"
                                        aria-describedby="profile-errors"
                                    @endif
                                >
                            </div>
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
                                Cada diseño tiene una paleta inicial que puedes cambiar.
                            </p>
                            <div class="junova-avatar-categories" role="group" aria-label="Categorías de avatares" hidden>
                                @foreach (collect($avatars)->pluck('category')->unique() as $category)
                                    <button type="button" data-category="{{ $category }}">{{ $category }}</button>
                                @endforeach
                            </div>
                            <div class="junova-avatar-grid" data-avatar-picker>
                                @foreach ($avatars as $slug => $avatar)
                                    @php($defaultPalette = $avatarPalettes[$avatar['default_palette']])
                                    @php($avatarImage = asset("images/avatars/aesthetic/{$slug}/{$avatar['default_palette']}.svg"))
                                    <label
                                        class="junova-avatar-option"
                                        data-group="{{ $avatar['category'] }}"
                                        title="{{ $avatar['name'] }}"
                                        style="--avatar-option-color: {{ $defaultPalette['primary'] }}"
                                    >
                                        <input
                                            class="junova-avatar-option__input"
                                            type="radio"
                                            name="avatar"
                                            value="{{ $slug }}"
                                            data-avatar-base="{{ asset('images/avatars/aesthetic/'.$slug) }}"
                                            data-avatar-default-palette="{{ $avatar['default_palette'] }}"
                                            @checked($avatarSelection === $slug)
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
                                        <span class="junova-avatar-option__name">{{ Str::before($avatar['name'], ' · ') }}<span> · {{ Str::after($avatar['name'], ' · ') }}</span></span>
                                        <span class="junova-avatar-option__palette" aria-hidden="true">
                                            @foreach (['primary', 'light', 'accent'] as $colorKey)
                                                <span style="--avatar-swatch-color: {{ $defaultPalette[$colorKey] }}"></span>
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

                        <fieldset
                            class="junova-palette-picker"
                            data-avatar-palette-picker
                            @disabled(! $hasAvatarSelection)
                            @if ($errors->has('avatar_palette'))
                                aria-invalid="true"
                                aria-describedby="profile-palette-help profile-errors"
                            @else
                                aria-describedby="profile-palette-help"
                            @endif
                        >
                            <legend class="sr-only">Paleta de colores</legend>
                            <div class="junova-palette-heading">
                                <img data-palette-preview width="48" height="48" alt="" hidden>
                                <div>
                                    <strong aria-hidden="true">Paleta de colores</strong>
                                    <p id="profile-palette-help" aria-live="polite" class="junova-avatar-picker__help">
                                        Elige un avatar para probar los colores.
                                    </p>
                                </div>
                            </div>
                            <div class="junova-palette-grid">
                                @foreach ($avatarPalettes as $paletteId => $palette)
                                    <label
                                        class="junova-palette-option"
                                        style="--avatar-palette-color: {{ $palette['primary'] }}"
                                    >
                                        <input
                                            class="junova-avatar-option__input"
                                            type="radio"
                                            name="avatar_palette"
                                            value="{{ $paletteId }}"
                                            data-avatar-primary="{{ $palette['primary'] }}"
                                            data-avatar-secondary="{{ $palette['light'] }}"
                                            @checked(old('avatar_palette', $selectedAvatarPaletteId) === $paletteId)
                                        >
                                        <span class="junova-palette-option__swatches" aria-hidden="true">
                                            @foreach (['primary', 'light', 'accent'] as $colorKey)
                                                <span style="--avatar-swatch-color: {{ $palette[$colorKey] }}"></span>
                                            @endforeach
                                        </span>
                                        <span class="junova-palette-option__name">{{ $palette['name'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <button class="junova-profile-submit" type="submit">Guardar cambios</button>
                    </form>
                </section>

                <div class="junova-profile-account">
                    <figure class="junova-pass" data-profile-pass
                        data-name="{{ $user->name ?: $user->getFilamentName() }}"
                        data-username="{{ $user->username }}"
                        data-mark="{{ asset('images/junova-mark-dark.svg') }}"
                        data-avatar="{{ $user->getFilamentAvatarUrl() }}">
                        <div class="junova-pass__stage" aria-hidden="true">
                            <canvas width="1024" height="1440" data-front></canvas>
                            <canvas width="1024" height="1440" data-back hidden></canvas>
                        </div>
                        <figcaption>
                            <span class="sr-only">Carnet JUNOVA de {{ $user->name }}, usuario {{ $user->username }}.</span>
                            <span class="junova-pass__hint">Arrastra el carnet para moverlo</span>
                            <button type="button" data-flip>
                                <x-heroicon-o-arrow-path aria-hidden="true" />
                                Girar carnet
                            </button>
                        </figcaption>
                    </figure>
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
            const palettePicker = document.querySelector('[data-avatar-palette-picker]');

            if (!(avatarPicker instanceof HTMLElement) || !(palettePicker instanceof HTMLElement)) {
                return;
            }

            const avatarPreview = document.querySelector('[data-avatar-preview]');
            const avatarPreviewCard = document.querySelector('[data-avatar-preview-card]');
            const palettePreview = document.querySelector('[data-palette-preview]');
            const nickname = document.getElementById('nickname');
            const displayName = document.querySelector('[data-display-name]');
            const showName = () => {
                displayName.textContent = nickname.value.trim() || displayName.dataset.default;
            };
            nickname.addEventListener('input', showName);
            showName();

            const categories = document.querySelector('.junova-avatar-categories');
            const options = [...avatarPicker.querySelectorAll('[data-group]')];
            const showGroup = (group) => {
                for (const button of categories.children) {
                    button.setAttribute('aria-pressed', String(button.dataset.category === group));
                }
                for (const option of options) {
                    option.hidden = option.dataset.group !== group;
                }
            };
            categories.addEventListener('click', (event) => {
                if (event.target.dataset.category) showGroup(event.target.dataset.category);
            });
            showGroup(avatarPicker.querySelector(':checked')?.closest('[data-group]').dataset.group
                ?? options[0]?.dataset.group);
            categories.hidden = false;

            const paintOption = (input, palette) => {
                const option = input.closest('label');
                const url = input.dataset.avatarBase + '/' + encodeURIComponent(palette.value) + '.svg';
                option.querySelector('img').src = url;
                option.style.setProperty('--avatar-option-color', palette.dataset.avatarPrimary);
                const colors = palette.closest('label').querySelectorAll('.junova-palette-option__swatches span');
                option.querySelectorAll('.junova-avatar-option__palette span').forEach((swatch, index) => {
                    swatch.style.setProperty('--avatar-swatch-color', colors[index].style.getPropertyValue('--avatar-swatch-color'));
                });
                return url;
            };
            let previousAvatar;
            const updateAvatarPreview = () => {
                const avatarInput = avatarPicker.querySelector('input[name="avatar"]:checked');
                const paletteInput = palettePicker.querySelector('input[name="avatar_palette"]:checked');

                if (
                    !(avatarInput instanceof HTMLInputElement)
                    || !(paletteInput instanceof HTMLInputElement)
                    || !avatarInput.dataset.avatarBase
                    || !paletteInput.dataset.avatarPrimary
                    || !paletteInput.dataset.avatarSecondary
                ) {
                    return;
                }

                if (avatarPreviewCard instanceof HTMLElement) {
                    avatarPreviewCard.style.setProperty('--profile-avatar-color-primary', paletteInput.dataset.avatarPrimary);
                    avatarPreviewCard.style.setProperty('--profile-avatar-color-secondary', paletteInput.dataset.avatarSecondary);
                    avatarPreviewCard.dataset.hasAvatar = 'true';
                }

                if (!(avatarPreview instanceof HTMLElement)) {
                    return;
                }

                let image = avatarPreview.querySelector('img');

                if (!(image instanceof HTMLImageElement)) {
                    image = document.createElement('img');
                    image.alt = '';
                    avatarPreview.replaceChildren(image);
                }

                if (previousAvatar && previousAvatar !== avatarInput) {
                    const initial = [...palettePicker.querySelectorAll('input')].find(input =>
                        input.value === previousAvatar.dataset.avatarDefaultPalette);
                    if (initial) paintOption(previousAvatar, initial);
                }
                previousAvatar = avatarInput;
                image.src = paintOption(avatarInput, paletteInput);
                palettePreview.src = image.src;
                palettePreview.hidden = false;
                document.getElementById('profile-palette-help').textContent =
                    avatarInput.closest('label').title + ' · ' + paletteInput.closest('label').textContent.trim();
                avatarPreview.dispatchEvent(new Event('portraitchange'));
            };
            updateAvatarPreview();

            avatarPicker.addEventListener('change', (event) => {
                const input = event.target;

                if (
                    !(input instanceof HTMLInputElement)
                    || input.name !== 'avatar'
                    || !input.checked
                    || !input.dataset.avatarDefaultPalette
                ) {
                    return;
                }

                palettePicker.disabled = false;
                const defaultPaletteInput = Array.from(
                    palettePicker.querySelectorAll('input[name="avatar_palette"]'),
                ).find((palette) => palette.value === input.dataset.avatarDefaultPalette);

                if (!(defaultPaletteInput instanceof HTMLInputElement)) {
                    throw new Error(`Unknown default avatar palette: ${input.dataset.avatarDefaultPalette}`);
                }

                defaultPaletteInput.checked = true;
                updateAvatarPreview();
            });

            palettePicker.addEventListener('change', (event) => {
                const input = event.target;

                if (input instanceof HTMLInputElement && input.name === 'avatar_palette' && input.checked) {
                    updateAvatarPreview();
                }
            });
        })();
    </script>
</body>
</html>
