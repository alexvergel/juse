const root = document.documentElement;
const themeToggle = document.querySelector('[data-theme-toggle]');
const themeColorMeta = document.querySelector('meta[name="theme-color"]');

function updateThemeToggle() {
    const isDark = root.classList.contains('dark');
    themeColorMeta?.setAttribute('content', isDark ? '#071321' : '#edf4fa');

    if (themeToggle instanceof HTMLButtonElement) {
        themeToggle.setAttribute('aria-pressed', String(isDark));
        themeToggle.setAttribute('aria-label', isDark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro');

        themeToggle.querySelector('[data-theme-icon="sun"]')?.classList.toggle('hidden', !isDark);
        themeToggle.querySelector('[data-theme-icon="moon"]')?.classList.toggle('hidden', isDark);
    }
}

updateThemeToggle();

themeToggle?.addEventListener('click', () => {
    const isDark = root.classList.toggle('dark');

    localStorage.setItem('orbit-theme', isDark ? 'dark' : 'light');
    updateThemeToggle();
});

const orbitSystem = document.querySelector('[data-orbit-system]');
const orbitTracks = orbitSystem?.querySelector('[data-orbit-tracks]');
const orbitMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
let orbitIsVisible = true;

function updateOrbitMotion() {
    const isPaused = orbitMotionPreference.matches || document.hidden || !orbitIsVisible;

    orbitSystem?.setAttribute('data-orbit-paused', String(isPaused));
}

if (orbitSystem instanceof HTMLElement) {
    orbitMotionPreference.addEventListener('change', updateOrbitMotion);

    document.addEventListener('visibilitychange', updateOrbitMotion);

    if ('IntersectionObserver' in window) {
        const orbitVisibilityObserver = new IntersectionObserver(([entry]) => {
            orbitIsVisible = entry.isIntersecting;
            updateOrbitMotion();
        });

        orbitVisibilityObserver.observe(orbitSystem);
    }

    updateOrbitMotion();

    if (orbitTracks instanceof SVGSVGElement) {
        let currentRotation = 0;
        let activeRingDrag = null;

        orbitTracks.addEventListener('pointerdown', (event) => {
            if (!(event.target instanceof SVGElement)
                || event.target.tagName.toLowerCase() !== 'ellipse'
                || event.button !== 0) {
                return;
            }

            const bounds = orbitSystem.getBoundingClientRect();
            const centerX = bounds.left + bounds.width / 2;
            const centerY = bounds.top + bounds.height / 2;
            const startAngle = Math.atan2(event.clientY - centerY, event.clientX - centerX) * (180 / Math.PI);

            activeRingDrag = {
                pointerId: event.pointerId,
                centerX,
                centerY,
                lastAngle: startAngle,
                lastX: event.clientX,
                bounds,
                isTouch: event.pointerType === 'touch',
            };

            orbitTracks.setPointerCapture(event.pointerId);
            orbitTracks.classList.add('is-rotating');
            event.preventDefault();
        });

        orbitTracks.addEventListener('pointermove', (event) => {
            if (activeRingDrag?.pointerId !== event.pointerId) {
                return;
            }

            if (activeRingDrag.isTouch) {
                currentRotation += ((event.clientX - activeRingDrag.lastX) / activeRingDrag.bounds.width) * 180;
                activeRingDrag.lastX = event.clientX;
            } else {
                const angle = Math.atan2(
                    event.clientY - activeRingDrag.centerY,
                    event.clientX - activeRingDrag.centerX,
                ) * (180 / Math.PI);
                let angleChange = angle - activeRingDrag.lastAngle;

                if (angleChange > 180) {
                    angleChange -= 360;
                } else if (angleChange < -180) {
                    angleChange += 360;
                }

                currentRotation += angleChange;
                activeRingDrag.lastAngle = angle;
            }

            orbitTracks.style.setProperty('--orbit-drag-angle', `${currentRotation}deg`);
        });

        const finishRingDrag = (event) => {
            if (activeRingDrag?.pointerId !== event.pointerId) {
                return;
            }

            if (orbitTracks.hasPointerCapture(event.pointerId)) {
                orbitTracks.releasePointerCapture(event.pointerId);
            }

            activeRingDrag = null;
            orbitTracks.classList.remove('is-rotating');
        };

        orbitTracks.addEventListener('pointerup', finishRingDrag);
        orbitTracks.addEventListener('pointercancel', finishRingDrag);
    }

    orbitSystem.querySelectorAll('[data-orbit-draggable]').forEach((planet) => {
        if (!(planet instanceof HTMLAnchorElement)) {
            return;
        }

        let activePlanetDrag = null;
        let suppressClick = false;

        planet.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) {
                return;
            }

            const planetBounds = planet.getBoundingClientRect();
            const systemBounds = orbitSystem.getBoundingClientRect();

            activePlanetDrag = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                startOffsetX: Number.parseFloat(planet.style.getPropertyValue('--drag-x')) || 0,
                startOffsetY: Number.parseFloat(planet.style.getPropertyValue('--drag-y')) || 0,
                minDeltaX: systemBounds.left - planetBounds.left,
                maxDeltaX: systemBounds.right - planetBounds.right,
                minDeltaY: systemBounds.top - planetBounds.top,
                maxDeltaY: systemBounds.bottom - planetBounds.bottom,
                moved: false,
            };

            planet.setPointerCapture(event.pointerId);
        });

        planet.addEventListener('pointermove', (event) => {
            if (activePlanetDrag?.pointerId !== event.pointerId) {
                return;
            }

            const distanceX = event.clientX - activePlanetDrag.startX;
            const distanceY = event.clientY - activePlanetDrag.startY;

            if (!activePlanetDrag.moved && Math.hypot(distanceX, distanceY) < 4) {
                return;
            }

            activePlanetDrag.moved = true;
            event.preventDefault();
            planet.classList.add('is-dragging');

            const deltaX = Math.min(
                activePlanetDrag.maxDeltaX,
                Math.max(activePlanetDrag.minDeltaX, distanceX),
            );
            const deltaY = Math.min(
                activePlanetDrag.maxDeltaY,
                Math.max(activePlanetDrag.minDeltaY, distanceY),
            );

            planet.style.setProperty('--drag-x', `${activePlanetDrag.startOffsetX + deltaX}px`);
            planet.style.setProperty('--drag-y', `${activePlanetDrag.startOffsetY + deltaY}px`);
        });

        const finishPlanetDrag = (event) => {
            if (activePlanetDrag?.pointerId !== event.pointerId) {
                return;
            }

            const wasDragged = activePlanetDrag.moved;

            if (planet.hasPointerCapture(event.pointerId)) {
                planet.releasePointerCapture(event.pointerId);
            }

            activePlanetDrag = null;
            planet.classList.remove('is-dragging');

            if (wasDragged) {
                suppressClick = true;
                window.setTimeout(() => {
                    suppressClick = false;
                }, 0);
            }
        };

        planet.addEventListener('pointerup', finishPlanetDrag);
        planet.addEventListener('pointercancel', finishPlanetDrag);
        planet.addEventListener('click', (event) => {
            if (!suppressClick) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();
        }, true);
    });
}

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
