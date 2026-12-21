export function initializeChromaGrid() {
    const pointerCapability = window.matchMedia('(hover: hover) and (pointer: fine)');
    const reducedMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (!pointerCapability.matches || reducedMotionPreference.matches) {
        return;
    }

    document.querySelectorAll('[data-chroma-grid]').forEach((grid) => {
        const cards = Array.from(grid.querySelectorAll('[data-chroma-card]'));
        const state = {
            x: 0,
            y: 0,
            targetX: 0,
            targetY: 0,
            power: 0,
            targetPower: 0,
            primed: false,
        };
        let animationFrame = 0;
        let previousTime = 0;
        let activeArt = null;

        const setCardOffsets = () => {
            const gridBounds = grid.getBoundingClientRect();

            cards.forEach((card) => {
                const bounds = card.getBoundingClientRect();

                card.style.setProperty('--chroma-offset-x', `${bounds.left - gridBounds.left}px`);
                card.style.setProperty('--chroma-offset-y', `${bounds.top - gridBounds.top}px`);
            });
        };

        const resetCardArt = () => {
            if (activeArt) {
                activeArt.style.removeProperty('transform');
                activeArt = null;
            }
        };

        const moveCardArt = (event) => {
            const card = event.target instanceof Element
                ? event.target.closest('[data-chroma-card]')
                : null;
            const art = card?.querySelector('.junova-workspace-card__art');

            if (activeArt && activeArt !== art) {
                resetCardArt();
            }

            if (!card || !art) {
                return;
            }

            const bounds = card.getBoundingClientRect();
            const x = ((event.clientX - bounds.left) / bounds.width - 0.5) * 30;
            const y = ((event.clientY - bounds.top) / bounds.height - 0.5) * 18;

            art.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0)`;
            activeArt = art;
        };

        const renderSpotlight = (time) => {
            animationFrame = 0;
            const delta = previousTime ? Math.min(0.05, (time - previousTime) / 1000) : 1 / 60;
            previousTime = time;
            const positionEase = 1 - Math.exp(-delta / (0.45 * 0.32));
            const powerDuration = state.targetPower > state.power ? 0.1 : 0.6 * 0.35;
            const powerEase = 1 - Math.exp(-delta / powerDuration);

            state.x += (state.targetX - state.x) * positionEase;
            state.y += (state.targetY - state.y) * positionEase;
            state.power += (state.targetPower - state.power) * powerEase;

            grid.style.setProperty('--chroma-x', `${state.x.toFixed(2)}px`);
            grid.style.setProperty('--chroma-y', `${state.y.toFixed(2)}px`);
            grid.style.setProperty('--chroma-power', state.power.toFixed(4));

            const settled = Math.abs(state.targetX - state.x) < 0.1
                && Math.abs(state.targetY - state.y) < 0.1
                && Math.abs(state.targetPower - state.power) < 0.002;

            if (settled) {
                state.x = state.targetX;
                state.y = state.targetY;
                state.power = state.targetPower;
                grid.style.setProperty('--chroma-power', state.power.toFixed(4));
                previousTime = 0;

                return;
            }

            animationFrame = window.requestAnimationFrame(renderSpotlight);
        };

        const wakeSpotlight = () => {
            if (!animationFrame) {
                animationFrame = window.requestAnimationFrame(renderSpotlight);
            }
        };

        const moveSpotlight = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }

            moveCardArt(event);

            const bounds = grid.getBoundingClientRect();

            state.targetX = event.clientX - bounds.left;
            state.targetY = event.clientY - bounds.top;

            if (!state.primed || state.power < 0.02) {
                state.x = state.targetX;
                state.y = state.targetY;
                state.primed = true;
            }

            state.targetPower = 1;
            setCardOffsets();
            wakeSpotlight();
        };

        const hideSpotlight = () => {
            resetCardArt();
            state.targetPower = 0;
            wakeSpotlight();
        };

        const resizeObserver = new ResizeObserver(setCardOffsets);
        resizeObserver.observe(grid);
        setCardOffsets();

        grid.addEventListener('pointermove', moveSpotlight);
        grid.addEventListener('pointerdown', moveSpotlight);
        grid.addEventListener('pointerleave', hideSpotlight);
        grid.addEventListener('pointercancel', hideSpotlight);
    });
}
