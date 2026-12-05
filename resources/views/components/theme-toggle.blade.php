@props(['variant' => 'header'])

<button
    type="button"
    data-theme-toggle
    aria-label="Cambiar a tema claro"
    aria-pressed="true"
    @class([
        'orbit-theme-toggle' => in_array($variant, ['header', 'login'], true),
        'orbit-login-theme-toggle' => $variant === 'login',
        'fi-sidebar-theme-toggle' => $variant === 'sidebar',
    ])
>
    <svg data-theme-icon="sun" aria-hidden="true" class="hidden size-[1.1rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="4"></circle>
        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
    </svg>
    <svg data-theme-icon="moon" aria-hidden="true" class="size-[1.1rem]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24">
        <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"></path>
    </svg>
    @if ($variant === 'sidebar')
        <span data-theme-label>Tema oscuro</span>
    @endif
</button>
