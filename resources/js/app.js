import { initializeGlowCursor } from './glow-cursor';
import './navigation';

const profilePass = document.querySelector('[data-profile-pass]');
if (profilePass) {
    import('./profile-pass').then(({ initPass }) => initPass(profilePass));
}

const profileToast = document.querySelector('[data-profile-toast]');
if (profileToast instanceof HTMLElement) {
    const dismissButton = profileToast.querySelector('[data-profile-toast-dismiss]');
    let dismissTimer;
    const dismissToast = () => {
        if (profileToast.dataset.dismissed === 'true') {
            return;
        }

        profileToast.dataset.dismissed = 'true';
        window.clearTimeout(dismissTimer);
        window.setTimeout(() => profileToast.remove(), 180);
    };

    dismissTimer = window.setTimeout(dismissToast, 5000);
    dismissButton?.addEventListener('click', dismissToast, { once: true });
}

// Let the first paint and the navigation transition finish before preparing WebGL.
window.addEventListener('pageshow', () => {
    setTimeout(() => {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(() => initializeGlowCursor(), { timeout: 700 });
        } else {
            initializeGlowCursor();
        }
    }, 200);
}, { once: true });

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
            const viewport = window.visualViewport;
            const viewportLeft = viewport?.offsetLeft ?? 0;
            const viewportTop = viewport?.offsetTop ?? 0;
            const viewportRight = viewportLeft + (viewport?.width ?? document.documentElement.clientWidth);
            const viewportBottom = viewportTop + (viewport?.height ?? document.documentElement.clientHeight);
            const safeArea = 12;
            const headerBottom = orbitSystem.closest('.orbit-shell')
                ?.querySelector('.orbit-header')
                ?.getBoundingClientRect()
                .bottom ?? viewportTop;
            const safeLeft = viewportLeft + safeArea;
            const safeTop = Math.max(viewportTop, headerBottom) + safeArea;
            const safeRight = viewportRight - safeArea;
            const safeBottom = viewportBottom - safeArea;
            const startOffsetX = Number.parseFloat(planet.style.getPropertyValue('--drag-x')) || 0;
            const startOffsetY = Number.parseFloat(planet.style.getPropertyValue('--drag-y')) || 0;
            const layoutLeft = planetBounds.left - startOffsetX;
            const layoutTop = planetBounds.top - startOffsetY;

            activePlanetDrag = {
                pointerId: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                startOffsetX,
                startOffsetY,
                minOffsetX: safeLeft - layoutLeft,
                maxOffsetX: safeRight - (layoutLeft + planetBounds.width),
                minOffsetY: safeTop - layoutTop,
                maxOffsetY: safeBottom - (layoutTop + planetBounds.height),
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

            const offsetX = Math.min(
                activePlanetDrag.maxOffsetX,
                Math.max(activePlanetDrag.minOffsetX, activePlanetDrag.startOffsetX + distanceX),
            );
            const offsetY = Math.min(
                activePlanetDrag.maxOffsetY,
                Math.max(activePlanetDrag.minOffsetY, activePlanetDrag.startOffsetY + distanceY),
            );

            planet.style.setProperty('--drag-x', `${offsetX}px`);
            planet.style.setProperty('--drag-y', `${offsetY}px`);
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

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    const inputId = toggle.getAttribute('aria-controls');
    const passwordInput = inputId ? document.getElementById(inputId) : null;
    const showIcon = toggle.querySelector('[data-password-icon="show"]');
    const hideIcon = toggle.querySelector('[data-password-icon="hide"]');

    if (!(passwordInput instanceof HTMLInputElement)) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';

        passwordInput.type = isVisible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!isVisible));
        toggle.setAttribute('aria-label', isVisible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        showIcon?.toggleAttribute('hidden', !isVisible);
        hideIcon?.toggleAttribute('hidden', isVisible);
    });
});

const registrationForm = document.querySelector('[data-orbit-registration]');

if (registrationForm instanceof HTMLFormElement) {
    const firstNamesInput = registrationForm.querySelector('[data-registration-first-names]');
    const paternalSurnameInput = registrationForm.querySelector('[data-registration-paternal-surname]');
    const maternalSurnameInput = registrationForm.querySelector('[data-registration-maternal-surname]');
    const usernameInput = registrationForm.querySelector('[data-registration-username]');
    const emailPreview = registrationForm.querySelector('[data-registration-email]');
    const emailUsername = emailPreview?.querySelector('[data-registration-email-username]');
    const suggestionsList = registrationForm.querySelector('[data-registration-suggestions]');
    const submitButton = registrationForm.querySelector('[data-registration-submit]');
    let usernameWasManuallyEdited = usernameInput instanceof HTMLInputElement && usernameInput.value.length > 0;

    if (firstNamesInput instanceof HTMLInputElement
        && paternalSurnameInput instanceof HTMLInputElement
        && maternalSurnameInput instanceof HTMLInputElement
        && usernameInput instanceof HTMLInputElement
        && emailPreview instanceof HTMLOutputElement
        && emailUsername instanceof HTMLSpanElement
        && suggestionsList instanceof HTMLElement
    ) {

        const normalizeUsernameLetters = (value) => value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z]/g, '');

        const fitUsername = (value, source) => {
            let username = normalizeUsernameLetters(value);
            const padding = normalizeUsernameLetters(source) || 'orbit';

            while (username.length < 8) {
                username += padding[username.length % padding.length];
            }

            return username.slice(0, 8);
        };

        const generateUsernameSuggestions = () => {
            const firstName = normalizeUsernameLetters(firstNamesInput.value.trim().split(/\s+/)[0] ?? '');
            const paternalSurname = normalizeUsernameLetters(paternalSurnameInput.value);
            const maternalSurname = normalizeUsernameLetters(maternalSurnameInput.value);
            const source = `${normalizeUsernameLetters(firstNamesInput.value)}${paternalSurname}${maternalSurname}`;

            if (!firstName || !paternalSurname) {
                return [];
            }

            const candidates = [
                fitUsername(`${firstName.slice(0, 4)}${paternalSurname.slice(0, 3)}${maternalSurname.slice(0, 1)}`, source),
                fitUsername(`${paternalSurname.slice(0, 3)}${firstName.slice(0, 4)}${maternalSurname.slice(0, 1)}`, source),
                fitUsername(`${paternalSurname.slice(0, 1)}${firstName.slice(0, 4)}${maternalSurname.slice(0, 3)}`, source),
                fitUsername(`${firstName.slice(0, 3)}${paternalSurname.slice(0, 4)}${maternalSurname.slice(0, 1)}`, source),
                fitUsername(`${firstName.slice(0, 4)}${paternalSurname.slice(0, 2)}${maternalSurname.slice(0, 2)}`, source),
            ];
            const usernames = [];

            candidates.forEach((candidate) => {
                if (/^[a-z]{8}$/.test(candidate) && !usernames.includes(candidate)) {
                    usernames.push(candidate);
                }
            });

            const base = fitUsername(firstName, source).slice(0, 4);

            for (let attempt = 0; usernames.length < 5 && attempt < 676; attempt += 1) {
                let suffix = '';
                let suffixNumber = attempt;

                for (let position = 0; position < 4; position += 1) {
                    suffix = String.fromCharCode(97 + (suffixNumber % 26)) + suffix;
                    suffixNumber = Math.floor(suffixNumber / 26);
                }

                const candidate = `${base}${suffix}`;

                if (!usernames.includes(candidate)) {
                    usernames.push(candidate);
                }
            }

            return usernames;
        };

        const updateEmailPreview = () => {
            const username = usernameInput.value;

            emailUsername.textContent = username || 'usuario';
            emailUsername.dataset.empty = String(!username);
        };

        const updateSubmitAvailability = () => {
            if (submitButton instanceof HTMLButtonElement) {
                const hasRequiredNames = normalizeUsernameLetters(firstNamesInput.value)
                    && normalizeUsernameLetters(paternalSurnameInput.value);

                submitButton.disabled = !hasRequiredNames || !/^[a-z]{8}$/.test(usernameInput.value);
            }
        };

        const updateSelectedSuggestion = () => {
            suggestionsList.querySelectorAll('[data-registration-choice]').forEach((choice) => {
                choice.setAttribute('aria-pressed', String(choice.textContent === usernameInput.value));
            });
        };

        const renderSuggestions = (usernames) => {
            suggestionsList.replaceChildren();

            usernames.forEach((username) => {
                const choice = document.createElement('button');
                choice.type = 'button';
                choice.className = 'orbit-registration__suggestion';
                choice.textContent = username;
                choice.setAttribute('aria-pressed', String(username === usernameInput.value));
                choice.setAttribute('data-registration-choice', '');
                choice.addEventListener('click', () => {
                    usernameInput.value = username;
                    usernameWasManuallyEdited = false;
                    updateEmailPreview();
                    updateSubmitAvailability();
                    updateSelectedSuggestion();
                });
                suggestionsList.append(choice);
            });
        };

        const updateUsernameSuggestions = () => {
            const localSuggestions = generateUsernameSuggestions();
            const firstName = normalizeUsernameLetters(firstNamesInput.value.trim().split(/\s+/)[0] ?? '');
            const paternalSurname = normalizeUsernameLetters(paternalSurnameInput.value);

            if (!firstName || !paternalSurname) {
                renderSuggestions([]);

                if (!usernameWasManuallyEdited) {
                    usernameInput.value = '';
                }

                updateEmailPreview();
                updateSubmitAvailability();

                return;
            }

            if (!usernameWasManuallyEdited) {
                usernameInput.value = localSuggestions[0] ?? '';
            }

            renderSuggestions(localSuggestions);
            updateEmailPreview();
            updateSubmitAvailability();
            updateSelectedSuggestion();
        };

        firstNamesInput.addEventListener('input', updateUsernameSuggestions);

        const preventSurnameSpaces = (event) => {
            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
            }
        };

        const removeSurnameSpaces = (event) => {
            const input = event.currentTarget;

            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            const cursorPosition = input.selectionStart ?? input.value.length;
            const sanitizedValue = input.value.replace(/\s/g, '');

            if (input.value !== sanitizedValue) {
                const sanitizedCursorPosition = input.value.slice(0, cursorPosition).replace(/\s/g, '').length;

                input.value = sanitizedValue;
                input.setSelectionRange(sanitizedCursorPosition, sanitizedCursorPosition);
            }

            updateUsernameSuggestions();
        };

        [paternalSurnameInput, maternalSurnameInput].forEach((input) => {
            input.addEventListener('keydown', preventSurnameSpaces);
            input.addEventListener('input', removeSurnameSpaces);
        });

        usernameInput.addEventListener('input', () => {
            const username = normalizeUsernameLetters(usernameInput.value).slice(0, 8);

            if (usernameInput.value !== username) {
                usernameInput.value = username;
            }

            usernameWasManuallyEdited = true;
            updateEmailPreview();
            updateSubmitAvailability();
            updateSelectedSuggestion();
        });

        registrationForm.addEventListener('submit', () => {
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = true;
                submitButton.textContent = 'Enviando solicitud…';
            }
        });

        updateUsernameSuggestions();
    }
}
