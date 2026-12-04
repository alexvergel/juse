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
