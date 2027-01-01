const heroSelector = "[data-mouse-follow][data-hero-animation]";
const animationModes = ["trame", "constellation", "ondes"];
const modeDuration = 30_000;
const transitionDuration = 3_500;
const gridSpacing = 28;
const rippleLifetime = 1_800;
const maximumRipples = 6;
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
const activeAnimations = new Map();

function createCanvas(className) {
    const canvas = document.createElement("canvas");

    canvas.className = className;
    canvas.setAttribute("aria-hidden", "true");

    return canvas;
}

function createHeroAnimation(hero) {
    const requestedMode = hero.dataset.heroAnimation;
    const modes = requestedMode === "alternance"
        ? animationModes
        : animationModes.includes(requestedMode)
            ? [requestedMode]
            : animationModes;
    const canvas = createCanvas("mouse-follow-canvas");
    const previousCanvas = createCanvas("mouse-follow-canvas mouse-follow-canvas--previous");
    const context = canvas.getContext("2d");
    const previousContext = previousCanvas.getContext("2d");

    if (!context || !previousContext) {
        return null;
    }

    hero.prepend(previousCanvas);
    hero.prepend(canvas);

    let width = 0;
    let height = 0;
    let pixelRatio = 1;
    let points = [];
    let stars = [];
    let ripples = [];
    let columnCount = 0;
    let pointerX = 0;
    let pointerY = 0;
    let lastPointerMove = 0;
    let mode = modes[0];
    let modeStartedAt = performance.now();
    let frameId = null;
    let fadeTimeout = null;
    let isVisible = false;
    let isDestroyed = false;

    hero.dataset.heroCurrentMode = mode;

    const accent = getComputedStyle(hero)
        .getPropertyValue("--color-emerald-500")
        .trim() || "#10b981";

    function resizeCanvas(target) {
        target.width = Math.round(width * pixelRatio);
        target.height = Math.round(height * pixelRatio);
        target.getContext("2d")?.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
    }

    function resize() {
        const bounds = hero.getBoundingClientRect();

        width = bounds.width;
        height = bounds.height;
        pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

        resizeCanvas(canvas);
        resizeCanvas(previousCanvas);

        columnCount = Math.max(1, Math.ceil((width - gridSpacing / 2) / gridSpacing));
        points = [];

        for (let y = gridSpacing / 2, row = 0; y < height; y += gridSpacing, row++) {
            for (let x = gridSpacing / 2, column = 0; x < width; x += gridSpacing, column++) {
                points.push({
                    originX: x,
                    originY: y,
                    x,
                    y,
                    velocityX: 0,
                    velocityY: 0,
                    energy: 0,
                    row,
                    column,
                });
            }
        }

        const starCount = Math.min(90, Math.max(20, Math.round(width * height / 5_200)));

        stars = Array.from({ length: starCount }, () => ({
            x: Math.random() * width,
            y: Math.random() * height,
            velocityX: (Math.random() - 0.5) * 0.35,
            velocityY: (Math.random() - 0.5) * 0.35,
            radius: 1 + Math.random() * 1.6,
        }));

        pointerX = width * 0.72;
        pointerY = height * 0.5;
        canvas.style.opacity = "";
        previousCanvas.style.opacity = "0";
        previousContext.clearRect(0, 0, width, height);

        if (fadeTimeout !== null) {
            window.clearTimeout(fadeTimeout);
            fadeTimeout = null;
        }

        draw(performance.now());
    }

    function drawGrid(time) {
        for (const point of points) {
            const distanceX = point.originX - pointerX;
            const distanceY = point.originY - pointerY;
            const distance = Math.hypot(distanceX, distanceY) || 1;
            let influence = Math.max(0, 1 - distance / 150);
            const ripple = Math.sin(distance * 0.05 - time * 3) * influence * 4;
            const push = influence * influence * 22 + ripple;
            const targetX = point.originX + (distanceX / distance) * push;
            const targetY = point.originY + (distanceY / distance) * push;

            for (const effect of ripples) {
                const effectX = point.originX - effect.x;
                const effectY = point.originY - effect.y;
                const effectDistance = Math.hypot(effectX, effectY) || 1;
                const effectInfluence = rippleInfluence(effect, effectDistance);

                point.velocityX += (effectX / effectDistance) * effectInfluence * 2.6;
                point.velocityY += (effectY / effectDistance) * effectInfluence * 2.6;
                influence = Math.max(influence, effectInfluence);
            }

            point.velocityX = (point.velocityX + (targetX - point.x) * 0.09) * 0.8;
            point.velocityY = (point.velocityY + (targetY - point.y) * 0.09) * 0.8;
            point.x += point.velocityX;
            point.y += point.velocityY;
            point.energy = influence;

            context.globalAlpha = 0.18 + influence * 0.6;
            context.beginPath();
            context.arc(point.x, point.y, 1.2 + influence * 1.8, 0, Math.PI * 2);
            context.fill();
        }

        context.lineWidth = 1;

        for (let index = 0; index < points.length; index++) {
            const point = points[index];

            if (point.energy < 0.35) {
                continue;
            }

            const right = point.column + 1 < columnCount ? points[index + 1] : null;
            const below = points[index + columnCount];

            for (const neighbor of [right, below]) {
                if (!neighbor) {
                    continue;
                }

                context.globalAlpha = Math.max(point.energy, neighbor.energy) * 0.4;
                context.beginPath();
                context.moveTo(point.x, point.y);
                context.lineTo(neighbor.x, neighbor.y);
                context.stroke();
            }
        }
    }

    function drawConstellation() {
        context.lineWidth = 1;

        for (let index = 0; index < stars.length; index++) {
            const star = stars[index];
            const mouseDistanceX = pointerX - star.x;
            const mouseDistanceY = pointerY - star.y;
            const mouseDistance = Math.hypot(mouseDistanceX, mouseDistanceY);

            star.x = (star.x + star.velocityX + width) % width;
            star.y = (star.y + star.velocityY + height) % height;

            if (mouseDistance < 180 && mouseDistance > 40) {
                star.x += (mouseDistanceX / mouseDistance) * 0.5;
                star.y += (mouseDistanceY / mouseDistance) * 0.5;
            }

            for (const effect of ripples) {
                const effectX = star.x - effect.x;
                const effectY = star.y - effect.y;
                const effectDistance = Math.hypot(effectX, effectY) || 1;
                const effectInfluence = rippleInfluence(effect, effectDistance);

                star.x += (effectX / effectDistance) * effectInfluence * 5;
                star.y += (effectY / effectDistance) * effectInfluence * 5;
            }

            for (let neighborIndex = index + 1; neighborIndex < stars.length; neighborIndex++) {
                const neighbor = stars[neighborIndex];
                const distance = Math.hypot(star.x - neighbor.x, star.y - neighbor.y);

                if (distance < 95) {
                    context.globalAlpha = (1 - distance / 95) * 0.35;
                    context.beginPath();
                    context.moveTo(star.x, star.y);
                    context.lineTo(neighbor.x, neighbor.y);
                    context.stroke();
                }
            }

            if (mouseDistance < 160) {
                context.globalAlpha = (1 - mouseDistance / 160) * 0.7;
                context.beginPath();
                context.moveTo(star.x, star.y);
                context.lineTo(pointerX, pointerY);
                context.stroke();
            }

            context.globalAlpha = 0.6;
            context.beginPath();
            context.arc(star.x, star.y, star.radius, 0, Math.PI * 2);
            context.fill();
        }
    }

    function drawWaves(time) {
        for (let line = 0; line < 11; line++) {
            const baseY = height * (0.12 + line * 0.08);

            context.globalAlpha = 0.12 + line * 0.025;
            context.lineWidth = line % 4 === 0 ? 2 : 1;
            context.beginPath();

            for (let x = 0; x <= width + 8; x += 8) {
                const pointerInfluence = Math.exp(-(((x - pointerX) / 120) ** 2));
                let y = baseY
                    + Math.sin(x * 0.011 + time * 0.9 + line * 0.45) * 14
                    + Math.sin(x * 0.004 - time * 0.5 + line) * 18;

                y += (pointerY - y) * pointerInfluence * 0.45;

                for (const effect of ripples) {
                    const distance = Math.hypot(x - effect.x, baseY - effect.y);

                    y += Math.sin((distance - effect.radius) * 0.09)
                        * rippleInfluence(effect, distance)
                        * 26;
                }

                if (x === 0) {
                    context.moveTo(x, y);
                } else {
                    context.lineTo(x, y);
                }
            }

            context.stroke();
        }
    }

    function rippleInfluence(effect, distance) {
        return Math.exp(-(((distance - effect.radius) / 34) ** 2)) * effect.opacity;
    }

    function updateRipples(timestamp) {
        ripples = ripples.filter((effect) => {
            const elapsed = timestamp - effect.startedAt;

            if (elapsed >= rippleLifetime) {
                return false;
            }

            const progress = elapsed / rippleLifetime;

            effect.radius = (1 - (1 - progress) ** 3) * effect.maximumRadius;
            effect.opacity = (1 - progress) ** 2;

            return true;
        });
    }

    function drawRipples() {
        context.lineWidth = 1.2;

        for (const effect of ripples) {
            if (mode === "trame") {
                for (let ring = 0; ring < 2; ring++) {
                    const radius = effect.radius - ring * 26;

                    if (radius <= 0) {
                        continue;
                    }

                    context.globalAlpha = effect.opacity * (0.5 - ring * 0.25);
                    context.beginPath();
                    context.arc(effect.x, effect.y, radius, 0, Math.PI * 2);
                    context.stroke();
                }
            } else if (mode === "constellation") {
                const nodes = effect.spokes.map(([angle, scale]) => [
                    effect.x + Math.cos(angle) * effect.radius * scale,
                    effect.y + Math.sin(angle) * effect.radius * scale,
                ]);

                nodes.forEach(([x, y], index) => {
                    const [nextX, nextY] = nodes[(index + 1) % nodes.length];

                    context.globalAlpha = effect.opacity * 0.35;
                    context.beginPath();
                    context.moveTo(effect.x + (x - effect.x) * 0.7, effect.y + (y - effect.y) * 0.7);
                    context.lineTo(x, y);
                    context.moveTo(x, y);
                    context.lineTo(nextX, nextY);
                    context.stroke();

                    context.globalAlpha = effect.opacity;
                    context.beginPath();
                    context.arc(x, y, 1 + effect.opacity * 2, 0, Math.PI * 2);
                    context.fill();
                });
            } else {
                for (let ring = 0; ring < 4; ring++) {
                    const radius = effect.radius - ring * 30;

                    if (radius <= 0) {
                        continue;
                    }

                    context.globalAlpha = effect.opacity * (0.4 - ring * 0.08);
                    context.beginPath();
                    context.ellipse(effect.x, effect.y, radius * 1.5, radius * 0.55, 0, 0, Math.PI * 2);
                    context.stroke();
                }
            }
        }

        context.globalAlpha = 1;
    }

    function draw(timestamp) {
        if (width <= 0 || height <= 0) {
            return;
        }

        const time = timestamp / 1_000;

        updateRipples(timestamp);
        context.clearRect(0, 0, width, height);
        context.fillStyle = accent;
        context.strokeStyle = accent;

        if (mode === "trame") {
            drawGrid(time);
        } else if (mode === "constellation") {
            drawConstellation();
        } else {
            drawWaves(time);
        }

        drawRipples();
        context.globalAlpha = 1;
    }

    function updatePointer(timestamp) {
        if (timestamp - lastPointerMove <= 2_500) {
            return;
        }

        const time = timestamp / 1_000;
        const targetX = width * (0.72 + 0.18 * Math.cos(time * 0.5));
        const targetY = height * (0.5 + 0.3 * Math.sin(time * 0.8));

        pointerX += (targetX - pointerX) * 0.03;
        pointerY += (targetY - pointerY) * 0.03;
    }

    function advanceMode(timestamp) {
        if (modes.length < 2) {
            return;
        }

        previousContext.clearRect(0, 0, width, height);
        previousContext.drawImage(canvas, 0, 0, width, height);
        mode = modes[(modes.indexOf(mode) + 1) % modes.length];
        modeStartedAt = timestamp;
        hero.dataset.heroCurrentMode = mode;
        canvas.style.opacity = "0";
        previousCanvas.style.opacity = "0.55";

        window.requestAnimationFrame(() => {
            if (isDestroyed) {
                return;
            }

            canvas.style.opacity = "";
            previousCanvas.style.opacity = "0";
        });

        fadeTimeout = window.setTimeout(() => {
            previousContext.clearRect(0, 0, width, height);
            fadeTimeout = null;
        }, transitionDuration + 200);
    }

    function render(timestamp) {
        frameId = null;

        if (isDestroyed || !isVisible || document.hidden || reducedMotion.matches) {
            return;
        }

        if (modes.length > 1 && timestamp - modeStartedAt >= modeDuration) {
            advanceMode(timestamp);
        }

        updatePointer(timestamp);
        draw(timestamp);
        frameId = window.requestAnimationFrame(render);
    }

    function start() {
        if (frameId === null && isVisible && !document.hidden && !reducedMotion.matches) {
            frameId = window.requestAnimationFrame(render);
        }
    }

    function stop() {
        if (frameId !== null) {
            window.cancelAnimationFrame(frameId);
            frameId = null;
        }
    }

    function handlePointerMove(event) {
        if (event.pointerType === "touch" || reducedMotion.matches) {
            return;
        }

        const bounds = hero.getBoundingClientRect();

        pointerX = event.clientX - bounds.left;
        pointerY = event.clientY - bounds.top;
        lastPointerMove = performance.now();
        hero.style.setProperty("--mouse-follow-x", `${pointerX}px`);
        hero.style.setProperty("--mouse-follow-y", `${pointerY}px`);
        hero.dataset.mouseActive = "true";
    }

    function handlePointerLeave() {
        lastPointerMove = 0;
        delete hero.dataset.mouseActive;
    }

    function handlePointerDown(event) {
        if (reducedMotion.matches || (event.pointerType === "mouse" && event.button !== 0)) {
            return;
        }

        const bounds = hero.getBoundingClientRect();
        const x = event.clientX - bounds.left;
        const y = event.clientY - bounds.top;

        if (x < 0 || y < 0 || x > width || y > height) {
            return;
        }

        if (ripples.length >= maximumRipples) {
            ripples.shift();
        }

        const timestamp = performance.now();

        pointerX = x;
        pointerY = y;
        lastPointerMove = timestamp;
        hero.style.setProperty("--mouse-follow-x", `${x}px`);
        hero.style.setProperty("--mouse-follow-y", `${y}px`);
        hero.dataset.mouseActive = "true";
        ripples.push({
            x,
            y,
            startedAt: timestamp,
            radius: 0,
            opacity: 1,
            maximumRadius: Math.min(520, Math.max(width, height) * 0.6),
            spokes: Array.from({ length: 16 }, (_, index) => [
                (index / 16) * Math.PI * 2 + Math.random() * 0.3,
                0.35 + Math.random() * 0.4,
            ]),
        });
    }

    function handleVisibilityChange() {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    }

    hero.addEventListener("pointermove", handlePointerMove, { passive: true });
    hero.addEventListener("pointerleave", handlePointerLeave, { passive: true });
    hero.addEventListener("pointerdown", handlePointerDown);
    document.addEventListener("visibilitychange", handleVisibilityChange);

    const resizeObserver = typeof ResizeObserver === "undefined"
        ? null
        : new ResizeObserver(resize);
    const intersectionObserver = typeof IntersectionObserver === "undefined"
        ? null
        : new IntersectionObserver(([entry]) => {
            isVisible = entry.isIntersecting;

            if (isVisible) {
                start();
            } else {
                stop();
            }
        });

    resizeObserver?.observe(hero);
    intersectionObserver?.observe(hero);

    if (!intersectionObserver) {
        isVisible = true;
        start();
    }

    if (!resizeObserver) {
        window.addEventListener("resize", resize);
    }

    resize();

    return () => {
        isDestroyed = true;
        stop();
        resizeObserver?.disconnect();
        intersectionObserver?.disconnect();
        hero.removeEventListener("pointermove", handlePointerMove);
        hero.removeEventListener("pointerleave", handlePointerLeave);
        hero.removeEventListener("pointerdown", handlePointerDown);
        document.removeEventListener("visibilitychange", handleVisibilityChange);
        window.removeEventListener("resize", resize);

        if (fadeTimeout !== null) {
            window.clearTimeout(fadeTimeout);
        }

        delete hero.dataset.heroCurrentMode;
        delete hero.dataset.mouseActive;
        canvas.remove();
        previousCanvas.remove();
    };
}

function syncHeroAnimations() {
    const heroes = new Set(document.querySelectorAll(heroSelector));

    for (const [hero, cleanup] of activeAnimations) {
        if (!heroes.has(hero) || reducedMotion.matches) {
            cleanup();
            activeAnimations.delete(hero);
        }
    }

    if (reducedMotion.matches) {
        return;
    }

    for (const hero of heroes) {
        if (!activeAnimations.has(hero)) {
            const cleanup = createHeroAnimation(hero);

            if (cleanup) {
                activeAnimations.set(hero, cleanup);
            }
        }
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", syncHeroAnimations, { once: true });
} else {
    syncHeroAnimations();
}

document.addEventListener("livewire:navigated", syncHeroAnimations);
reducedMotion.addEventListener("change", syncHeroAnimations);
