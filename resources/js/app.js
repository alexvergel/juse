const root = document.documentElement;
const themeToggle = document.querySelector('[data-theme-toggle]');

function updateThemeToggle() {
    if (!(themeToggle instanceof HTMLButtonElement)) {
        return;
    }

    const isDark = root.classList.contains('dark');
    themeToggle.setAttribute('aria-pressed', String(isDark));
    themeToggle.setAttribute('aria-label', isDark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro');

    themeToggle.querySelector('[data-theme-icon="sun"]')?.classList.toggle('hidden', isDark);
    themeToggle.querySelector('[data-theme-icon="moon"]')?.classList.toggle('hidden', !isDark);
}

updateThemeToggle();

themeToggle?.addEventListener('click', () => {
    const isDark = root.classList.toggle('dark');

    localStorage.setItem('orbit-theme', isDark ? 'dark' : 'light');
    updateThemeToggle();
});

const orbitLoadingScreen = document.querySelector('[data-orbit-loading-screen]');
const orbitLoadingLabel = document.querySelector('[data-orbit-loading-label]');

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const link = event.target.closest('a[data-orbit-navigation]');

    if (!(link instanceof HTMLAnchorElement)
        || event.defaultPrevented
        || event.button !== 0
        || event.metaKey
        || event.ctrlKey
        || event.shiftKey
        || event.altKey
        || link.target === '_blank'
        || link.origin !== window.location.origin) {
        return;
    }

    document.body.dataset.orbitLoading = 'true';
    document.body.setAttribute('aria-busy', 'true');
    if (orbitLoadingLabel instanceof HTMLElement && link.dataset.orbitLabel) {
        orbitLoadingLabel.textContent = link.dataset.orbitLabel;
    }
    orbitLoadingScreen?.setAttribute('aria-hidden', 'false');
});

window.addEventListener('pageshow', () => {
    delete document.body.dataset.orbitLoading;
    document.body.removeAttribute('aria-busy');
    orbitLoadingScreen?.setAttribute('aria-hidden', 'true');
});
