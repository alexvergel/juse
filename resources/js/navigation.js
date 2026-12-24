// Native navigation starts immediately. Only show a placeholder if the response takes time.
const loader = document.querySelector('[data-orbit-loading-screen]');

if (loader) {
    const status = loader.querySelector('[role="status"]');
    const destinations = new Map([
        [loader.dataset.loginUrl, 'login'],
        [loader.dataset.registerUrl, 'register'],
    ]);
    let pending;
    let recovery;

    const reset = () => {
        clearTimeout(pending);
        clearTimeout(recovery);
        delete document.documentElement.dataset.junovaLeaving;
        delete loader.dataset.screen;
        loader.setAttribute('aria-hidden', 'true');
        status.textContent = '';
    };

    const show = (event, screen, label) => {
        reset();
        document.documentElement.dataset.junovaLeaving = '';
        // A cancelled request may leave the current document in place.
        recovery = setTimeout(reset, 12000);
        pending = setTimeout(() => {
            if (event.defaultPrevented || document.hidden) return reset();

            const header = document.querySelector('.junova-header');
            const edge = Math.max(0, header?.getBoundingClientRect().bottom ?? 0);
            loader.style.setProperty('--public-header-height', edge + 'px');
            loader.dataset.screen = screen;
            loader.setAttribute('aria-hidden', 'false');
            status.textContent = label;
        }, 180);
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey
            || event.altKey || event.shiftKey || !(event.target instanceof Element)) return;

        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || link.origin !== location.origin
            || (link.target && link.target !== '_self') || link.href === location.href) return;

        const screen = link.hasAttribute('data-orbit-navigation') ? 'workspace' : destinations.get(link.href);
        if (screen) show(event, screen, link.dataset.orbitLabel || 'Cargando formulario…');
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        const destination = destinations.get(form.action);
        if (destination === 'login') show(event, 'workspace', 'Iniciando sesión…');
        if (destination === 'register') show(event, 'register', 'Enviando solicitud…');
    });

    window.addEventListener('pageshow', reset);
    window.addEventListener('pagehide', reset);
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') reset();
    });
}
