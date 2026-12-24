@php($avatarOption = auth()->user()?->getAvatarOption())
@php($avatarPalette = $avatarOption['palette'] ?? [])
@php($userDisplayName = auth()->user()?->getFilamentName())
<style>
    @view-transition { navigation: auto; }
    html { background-color: var(--orbit-space, #e9eff5); }
    html.dark { background-color: var(--orbit-space, #071321); }
</style>
<script data-navigate-once>
    (() => {
        if (window.orbitThemePreferenceInitialized) {
            return;
        }

        window.orbitThemePreferenceInitialized = true;

        const orbitThemeKey = 'orbit-theme';
        const filamentThemeKey = 'filament:theme:mode';
        const root = document.documentElement;
        const avatarPalette = {{ Illuminate\Support\Js::from($avatarPalette) }};
        const userDisplayName = {{ Illuminate\Support\Js::from($userDisplayName) }};
        const themeColorMeta = document.querySelector('meta[name="theme-color"]');

        const synchronizeAvatarIdentity = () => {
            const primaryColor = avatarPalette[0];
            const secondaryColor = avatarPalette[1] ?? primaryColor;

            if (typeof primaryColor === 'string') {
                root.style.setProperty('--junova-avatar-primary', primaryColor);
                root.style.setProperty('--junova-avatar-secondary', secondaryColor);
            }

            document.querySelectorAll('.fi-user-menu-trigger').forEach((trigger) => {
                if (!(trigger instanceof HTMLButtonElement)) {
                    return;
                }

                if (typeof primaryColor === 'string') {
                    trigger.dataset.avatarPersonalized = 'true';
                }

                if (
                    trigger.closest('.fi-topbar')
                    && typeof userDisplayName === 'string'
                    && userDisplayName.length > 0
                ) {
                    trigger.dataset.userName = userDisplayName;
                    trigger.setAttribute('aria-label', `Menú de ${userDisplayName}`);
                }
            });
        };

        synchronizeAvatarIdentity();
        document.addEventListener('DOMContentLoaded', synchronizeAvatarIdentity, { once: true });
        document.addEventListener('livewire:navigated', synchronizeAvatarIdentity);

        const resolveTheme = (preference) => {
            if (preference === 'light' || preference === 'dark') {
                return preference;
            }

            if (preference === 'system') {
                return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }

            return 'dark';
        };

        const updateThemeControls = (theme) => {
            const isDark = theme === 'dark';

            themeColorMeta?.setAttribute('content', isDark ? '#071321' : '#edf4fa');

            document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
                if (!(toggle instanceof HTMLButtonElement)) {
                    return;
                }

                toggle.setAttribute('data-on', String(isDark));

                if (toggle.getAttribute('role') === 'switch') {
                    toggle.setAttribute('aria-checked', String(isDark));
                } else {
                    toggle.setAttribute('aria-pressed', String(isDark));
                    toggle.setAttribute('aria-label', isDark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro');
                }

                toggle.querySelector('[data-theme-icon="sun"]')?.classList.toggle('hidden', !isDark);
                toggle.querySelector('[data-theme-icon="moon"]')?.classList.toggle('hidden', isDark);

                const label = toggle.querySelector('[data-theme-label]');

                if (label instanceof HTMLElement) {
                    label.textContent = isDark ? 'Tema oscuro' : 'Tema claro';
                }
            });
        };

        const applyTheme = (theme, persist = false) => {
            const isDark = theme === 'dark';

            root.classList.toggle('dark', isDark);
            document.querySelectorAll('img[data-junova-mark]').forEach((mark) => {
                if (!(mark instanceof HTMLImageElement)) {
                    return;
                }

                const source = isDark ? mark.dataset.junovaMarkDark : mark.dataset.junovaMarkLight;

                if (source && mark.getAttribute('src') !== source) {
                    mark.setAttribute('src', source);
                }
            });
            updateThemeControls(theme);

            if (persist) {
                localStorage.setItem(orbitThemeKey, theme);
                localStorage.setItem(filamentThemeKey, theme);
            }
        };

        const readTheme = () => resolveTheme(
            localStorage.getItem(orbitThemeKey) ?? localStorage.getItem(filamentThemeKey),
        );

        const initialTheme = readTheme();
        applyTheme(initialTheme);

        if (root.classList.contains('fi')) {
            localStorage.setItem('filament:sidebar:collapsed_groups', '[]');
        }

        if (
            localStorage.getItem(orbitThemeKey) !== initialTheme
            || localStorage.getItem(filamentThemeKey) !== initialTheme
        ) {
            applyTheme(initialTheme, true);
        }

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const toggle = event.target.closest('[data-theme-toggle]');

            if (!(toggle instanceof HTMLButtonElement)) {
                return;
            }

            event.preventDefault();
            applyTheme(root.classList.contains('dark') ? 'light' : 'dark', true);
        });

        const synchronizeTheme = () => applyTheme(readTheme());

        window.addEventListener('storage', (event) => {
            if ([orbitThemeKey, filamentThemeKey].includes(event.key)) {
                synchronizeTheme();
            }
        });

        document.addEventListener('livewire:navigated', synchronizeTheme);
        document.addEventListener('livewire:navigating', (event) => {
            // Ask Livewire to crossfade the whole page once, without naming nested main elements.
            root.setAttribute('wire:transition.navigate', 'root');
            event.detail.onSwap(synchronizeTheme);
        });
        document.addEventListener('DOMContentLoaded', synchronizeTheme, { once: true });
    })();
</script>
