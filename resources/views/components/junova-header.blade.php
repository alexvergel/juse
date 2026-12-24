@props(['user'])

@php($avatarOption = $user?->getAvatarOption())
@php($avatarPalette = $avatarOption['palette'] ?? [])

<header class="junova-header">
    <a href="{{ route('home') }}" aria-label="JUNOVA, inicio" class="junova-brand">
        <x-juse-mark alt="" class="junova-brand__mark" />
        <span class="junova-brand__copy">
            <span class="junova-brand__name">JUNOVA</span>
            <span class="junova-brand__subtitle">JUSE Consultoría Integral</span>
        </span>
    </a>

    <div class="junova-header__actions">
        @if (isset($welcomeDate))
            {{ $welcomeDate }}
        @elseif (! $user)
            <a
                href="{{ route('registration.create') }}"
                aria-label="Solicitar acceso a JUNOVA"
                class="junova-header__link junova-header__link--secondary"
            >
                <span class="junova-header__link-full">Solicitar acceso</span>
                <span class="junova-header__link-compact" aria-hidden="true">Solicitar</span>
            </a>
            <a
                href="{{ route('login') }}"
                aria-label="Iniciar sesión en JUNOVA"
                class="junova-header__link junova-header__link--primary"
            >
                <span class="junova-header__link-full">Iniciar sesión</span>
                <span class="junova-header__link-compact" aria-hidden="true">Entrar</span>
            </a>
        @else
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="junova-header__link junova-header__link--secondary junova-header__logout"
                >
                    <span class="junova-header__link-full">Cerrar sesión</span>
                    <span class="junova-header__link-compact" aria-hidden="true">Salir</span>
                </button>
            </form>
        @endif
        <button
            type="button"
            data-theme-toggle
            aria-label="Cambiar a tema claro"
            aria-pressed="true"
            class="junova-theme-toggle"
        >
            <svg data-theme-icon="sun" aria-hidden="true" class="hidden size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="4.1" fill="currentColor" fill-opacity=".12"></circle>
                <circle cx="12" cy="12" r="1.8" fill="#43D4F5" stroke="none"></circle>
                <path d="M12 1.75v2.1m0 16.3v2.1m-10.25-10.25h2.1m16.3 0h2.1M4.75 4.75l1.48 1.48m11.54 11.54 1.48 1.48m0-14.5-1.48 1.48M6.23 17.77l-1.48 1.48"></path>
            </svg>
            <svg data-theme-icon="moon" aria-hidden="true" class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24">
                <path d="M20.15 15.28A8.8 8.8 0 0 1 8.72 3.85 8.8 8.8 0 1 0 20.15 15.28Z" fill="currentColor" fill-opacity=".12"></path>
                <path d="m17.1 3.15.58 1.62 1.62.58-1.62.58-.58 1.62-.58-1.62-1.62-.58 1.62-.58Z" fill="#43D4F5" stroke="none"></path>
                <circle cx="19.5" cy="12.3" r=".9" fill="#43D4F5" stroke="none"></circle>
                <circle cx="6.7" cy="7.1" r=".65" fill="currentColor" stroke="none"></circle>
            </svg>
        </button>
        @if ($user)
            <a
                href="{{ route('profile.show') }}"
                aria-label="Mi perfil"
                title="Mi perfil"
                class="junova-profile-link"
                @if ($avatarPalette)
                    data-avatar-personalized
                @endif
            >
                @if ($user->getFilamentAvatarUrl())
                    <img
                        src="{{ $user->getFilamentAvatarUrl() }}"
                        alt=""
                        width="44"
                        height="44"
                        class="junova-profile-link__image"
                    >
                @else
                    <span class="junova-profile-link__initial" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($user->getFilamentName(), 0, 1)) }}
                    </span>
                @endif
            </a>
        @endif
    </div>
</header>
