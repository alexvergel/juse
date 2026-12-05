const orbitSystem = document.querySelector('[data-orbit-system]');
const orbitTracks = orbitSystem?.querySelector('[data-orbit-tracks]');
const orbitMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
const orbitStarfield = document.querySelector('[data-orbit-starfield]');
const orbitCursor = document.querySelector('[data-orbit-cursor]');
const orbitShell = document.querySelector('.orbit-shell');
const orbitCursorCapability = window.matchMedia('(any-hover: hover) and (any-pointer: fine)');
let orbitIsVisible = true;

if (orbitStarfield instanceof HTMLCanvasElement
    && orbitCursor instanceof HTMLElement
    && orbitShell instanceof HTMLElement) {
    const starContext = orbitStarfield.getContext('2d');

    if (starContext) {
        const interactionRadius = 150;
        let starPoints = [];
        let starfieldAnimationFrame = 0;
        let pixelRatio = 1;
        let pointerPosition = null;
        let shellBounds = orbitShell.getBoundingClientRect();

        const getOrbitColors = () => {
            if (document.documentElement.classList.contains('dark')) {
                return {
                    star: '168, 204, 226',
                    cursor: '111, 218, 255',
                };
            }

            return {
                star: '45, 83, 112',
                cursor: '8, 120, 158',
            };
        };

        const createStarPoints = (width, height) => {
            let seed = 7919;
            const random = () => {
                seed = (seed * 16807) % 2147483647;

                return (seed - 1) / 2147483646;
            };
            const columns = Math.max(4, Math.ceil(width / 220));
            const rows = Math.max(3, Math.ceil(height / 190));
            const cellWidth = width / columns;
            const cellHeight = height / rows;
            const points = [];

            for (let row = 0; row < rows; row += 1) {
                for (let column = 0; column < columns; column += 1) {
                    if (random() < 0.08) {
                        continue;
                    }

                    points.push({
                        x: (column + 0.2 + random() * 0.6) * cellWidth,
                        y: (row + 0.2 + random() * 0.6) * cellHeight,
                        radius: 1 + random() * 0.8,
                        opacity: 0.42 + random() * 0.28,
                        driftX: 3 + random() * 6,
                        driftY: 3 + random() * 6,
                        speed: 0.5 + random() * 0.35,
                        phase: random() * Math.PI * 2,
                    });
                }
            }

            return points;
        };

        const drawStarfield = (timestamp) => {
            starfieldAnimationFrame = 0;
            const width = orbitStarfield.width / pixelRatio;
            const height = orbitStarfield.height / pixelRatio;
            const colors = getOrbitColors();
            const elapsed = timestamp / 1000;
            const pointerX = pointerPosition ? pointerPosition.x - shellBounds.left : null;
            const pointerY = pointerPosition ? pointerPosition.y - shellBounds.top : null;

            starContext.clearRect(0, 0, width, height);

            starPoints.forEach((star) => {
                let x = star.x + Math.sin(elapsed * star.speed + star.phase) * star.driftX;
                let y = star.y + Math.cos(elapsed * star.speed * 0.8 + star.phase) * star.driftY;
                let influence = 0;

                if (pointerX !== null && pointerY !== null) {
                    const distanceX = x - pointerX;
                    const distanceY = y - pointerY;
                    const distance = Math.hypot(distanceX, distanceY);

                    influence = Math.max(0, 1 - distance / interactionRadius);

                    if (influence > 0) {
                        const safeDistance = distance || 1;
                        const displacement = influence * 14;

                        x += (distanceX / safeDistance) * displacement;
                        y += (distanceY / safeDistance) * displacement;
                    }
                }

                const twinkle = 0.62 + (Math.sin(elapsed * star.speed * 2 + star.phase) + 1) * 0.19;
                const opacity = Math.min(1, star.opacity * twinkle + influence * 0.38);
                const radius = star.radius * (1 + influence * 1.4);

                if (influence > 0.03) {
                    const glow = starContext.createRadialGradient(x, y, 0, x, y, radius * 6);

                    glow.addColorStop(0, `rgba(${colors.cursor}, ${influence * 0.24})`);
                    glow.addColorStop(1, `rgba(${colors.cursor}, 0)`);
                    starContext.beginPath();
                    starContext.arc(x, y, radius * 6, 0, Math.PI * 2);
                    starContext.fillStyle = glow;
                    starContext.fill();
                }

                starContext.beginPath();
                starContext.arc(x, y, radius, 0, Math.PI * 2);
                starContext.fillStyle = `rgba(${influence > 0.03 ? colors.cursor : colors.star}, ${opacity})`;
                starContext.fill();
            });

            if (!orbitMotionPreference.matches && !document.hidden) {
                starfieldAnimationFrame = window.requestAnimationFrame(drawStarfield);
            }
        };

        const scheduleStarfieldDraw = () => {
            if (starfieldAnimationFrame === 0) {
                starfieldAnimationFrame = window.requestAnimationFrame(drawStarfield);
            }
        };

        const resizeStarfield = () => {
            pixelRatio = Math.min(window.devicePixelRatio || 1, 1.5);
            shellBounds = orbitShell.getBoundingClientRect();
            const width = orbitShell.clientWidth;
            const height = orbitShell.clientHeight;

            orbitStarfield.width = Math.round(width * pixelRatio);
            orbitStarfield.height = Math.round(height * pixelRatio);
            starContext.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
            starPoints = createStarPoints(width, height);
            scheduleStarfieldDraw();
        };

        const clearCustomCursor = () => {
            pointerPosition = null;
            orbitCursor.classList.remove('is-visible', 'is-interactive');
            scheduleStarfieldDraw();
        };

        const updateShellBounds = () => {
            shellBounds = orbitShell.getBoundingClientRect();
            scheduleStarfieldDraw();
        };

        const syncStarfieldMotion = () => {
            if (starfieldAnimationFrame !== 0 && (orbitMotionPreference.matches || document.hidden)) {
                window.cancelAnimationFrame(starfieldAnimationFrame);
                starfieldAnimationFrame = 0;
            }

            scheduleStarfieldDraw();
        };

        resizeStarfield();

        window.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'touch'
                || !orbitCursorCapability.matches
                || !(event.target instanceof Node)
                || !orbitShell.contains(event.target)) {
                return;
            }

            pointerPosition = { x: event.clientX, y: event.clientY };
            orbitCursor.style.transform = `translate3d(${event.clientX}px, ${event.clientY}px, 0)`;
            orbitCursor.classList.add('is-visible');
            orbitCursor.classList.toggle(
                'is-interactive',
                event.target instanceof Element
                    && Boolean(event.target.closest('a, button, [role="button"], input, select, textarea, [data-orbit-draggable], .orbit-system__tracks ellipse')),
            );
            scheduleStarfieldDraw();
        });

        window.addEventListener('resize', resizeStarfield);
        window.addEventListener('scroll', updateShellBounds, { passive: true });
        orbitShell.addEventListener('pointerleave', clearCustomCursor);
        window.addEventListener('blur', clearCustomCursor);
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                clearCustomCursor();
            }

            syncStarfieldMotion();
        });
        orbitMotionPreference.addEventListener('change', syncStarfieldMotion);

        new MutationObserver(scheduleStarfieldDraw).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
    }
}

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

const registrationForm = document.querySelector('[data-orbit-registration]');

if (registrationForm instanceof HTMLFormElement) {
    const firstNamesInput = registrationForm.querySelector('[data-registration-first-names]');
    const paternalSurnameInput = registrationForm.querySelector('[data-registration-paternal-surname]');
    const maternalSurnameInput = registrationForm.querySelector('[data-registration-maternal-surname]');
    const usernameInput = registrationForm.querySelector('[data-registration-username]');
    const emailPreview = registrationForm.querySelector('[data-registration-email]');
    const suggestionsList = registrationForm.querySelector('[data-registration-suggestions]');
    const feedback = registrationForm.querySelector('[data-registration-feedback]');
    const submitButton = registrationForm.querySelector('[data-registration-submit]');
    const emailDomain = registrationForm.dataset.emailDomain;
    const suggestionsUrl = registrationForm.dataset.suggestionsUrl;

    if (firstNamesInput instanceof HTMLInputElement
        && paternalSurnameInput instanceof HTMLInputElement
        && maternalSurnameInput instanceof HTMLInputElement
        && usernameInput instanceof HTMLInputElement
        && emailPreview instanceof HTMLInputElement
        && suggestionsList instanceof HTMLElement
        && feedback instanceof HTMLElement
        && emailDomain
        && suggestionsUrl) {
        let usernameWasEdited = Boolean(usernameInput.value);
        let suggestionTimeout = 0;
        let suggestionRequest = 0;

        const updateEmailPreview = () => {
            emailPreview.value = usernameInput.value
                ? `${usernameInput.value}@${emailDomain}`
                : '';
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
                    usernameWasEdited = true;
                    updateEmailPreview();
                    updateSelectedSuggestion();
                });
                suggestionsList.append(choice);
            });
        };

        const loadUsernameSuggestions = async () => {
            const firstNames = firstNamesInput.value.trim();
            const paternalSurname = paternalSurnameInput.value.trim();

            if (!firstNames || !paternalSurname) {
                feedback.textContent = 'Escribe tus nombres y apellido paterno para ver sugerencias.';
                renderSuggestions([]);

                return;
            }

            const requestId = ++suggestionRequest;
            const url = new URL(suggestionsUrl, window.location.origin);
            url.searchParams.set('first_names', firstNames);
            url.searchParams.set('paternal_surname', paternalSurname);
            url.searchParams.set('maternal_surname', maternalSurnameInput.value.trim());
            feedback.textContent = 'Buscando usuarios disponibles…';

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('No fue posible consultar las sugerencias de usuario.');
                }

                const payload = await response.json();

                if (requestId !== suggestionRequest) {
                    return;
                }

                if (!Array.isArray(payload.usernames)
                    || payload.usernames.some((username) => typeof username !== 'string')) {
                    throw new Error('La respuesta de sugerencias no tiene el formato esperado.');
                }

                renderSuggestions(payload.usernames);

                if (payload.usernames.length === 0) {
                    feedback.textContent = 'No hay sugerencias disponibles. Puedes escribir otro usuario de 8 letras.';

                    return;
                }

                if (!usernameWasEdited) {
                    usernameInput.value = payload.usernames[0];
                    updateEmailPreview();
                    updateSelectedSuggestion();
                }

                feedback.textContent = 'Elige una sugerencia o escribe otro usuario de 8 letras.';
            } catch {
                if (requestId === suggestionRequest) {
                    feedback.textContent = 'No se pudieron cargar las sugerencias. Puedes volver a intentarlo o escribir un usuario válido.';
                }
            }
        };

        const scheduleUsernameSuggestions = () => {
            usernameWasEdited = false;
            usernameInput.value = '';
            updateEmailPreview();
            renderSuggestions([]);
            window.clearTimeout(suggestionTimeout);
            suggestionRequest += 1;
            suggestionTimeout = window.setTimeout(loadUsernameSuggestions, 250);
        };

        firstNamesInput.addEventListener('input', scheduleUsernameSuggestions);
        paternalSurnameInput.addEventListener('input', scheduleUsernameSuggestions);
        maternalSurnameInput.addEventListener('input', scheduleUsernameSuggestions);
        usernameInput.addEventListener('input', () => {
            usernameInput.value = usernameInput.value.toLowerCase().replace(/[^a-z]/g, '').slice(0, 8);
            usernameWasEdited = true;
            updateEmailPreview();
            updateSelectedSuggestion();
        });

        registrationForm.addEventListener('submit', () => {
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = true;
                submitButton.textContent = 'Enviando solicitud…';
            }
        });

        updateEmailPreview();
        loadUsernameSuggestions();
    }
}
