const initializedLogos = new WeakMap();
const deferredLogoLoaders = new WeakMap();
const requestedLogos = new WeakSet();
let animationModulePromise;
let hasNavigated = false;

const removeDeferredLoader = (svg) => {
    deferredLogoLoaders.get(svg)?.();
    deferredLogoLoaders.delete(svg);
};

const startLogoAnimation = (svg, intro) => {
    if (initializedLogos.has(svg) || requestedLogos.has(svg)) {
        return;
    }

    removeDeferredLoader(svg);
    requestedLogos.add(svg);
    animationModulePromise ??= import("./gaudev-logo-animation");

    animationModulePromise
        .then(({ animateGaudevLogo }) => {
            if (!svg.isConnected) {
                return;
            }

            const animation = animateGaudevLogo(svg, { intro });

            if (animation) {
                initializedLogos.set(svg, animation);
            }
        })
        .catch((error) => {
            requestedLogos.delete(svg);
            console.error("GauDev: impossible de charger l’animation du logo.", error);
        });
};

const deferLogoAnimation = (svg, intro) => {
    if (intro === "inview") {
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.disconnect();
            startLogoAnimation(svg, intro);
        }, { threshold: 0.4 });

        observer.observe(svg);
        deferredLogoLoaders.set(svg, () => observer.disconnect());

        return;
    }

    if (intro === "none") {
        const zone = svg.closest("a") || svg;
        const onInteraction = () => startLogoAnimation(svg, intro);

        zone.addEventListener("pointerenter", onInteraction, { once: true, passive: true });
        zone.addEventListener("focusin", onInteraction, { once: true });
        deferredLogoLoaders.set(svg, () => {
            zone.removeEventListener("pointerenter", onInteraction);
            zone.removeEventListener("focusin", onInteraction);
        });

        return;
    }

    startLogoAnimation(svg, intro);
};

const destroyAnimatedLogos = () => {
    document.querySelectorAll("[data-gaudev-logo]").forEach((svg) => {
        removeDeferredLoader(svg);

        const animation = initializedLogos.get(svg);

        if (animation) {
            animation.destroy();
            initializedLogos.delete(svg);
            requestedLogos.delete(svg);
        }
    });
};

const initializeAnimatedLogos = () => {
    if (!window.matchMedia("(min-width: 768px) and (prefers-reduced-motion: no-preference)").matches) {
        return;
    }

    document.querySelectorAll("[data-gaudev-logo]").forEach((svg) => {
        if (initializedLogos.has(svg) || requestedLogos.has(svg) || deferredLogoLoaders.has(svg)) {
            return;
        }

        const intro = hasNavigated ? "none" : svg.dataset.gvIntro || "load";

        deferLogoAnimation(svg, intro);
    });
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeAnimatedLogos, {
        once: true,
    });
} else {
    initializeAnimatedLogos();
}

document.addEventListener("livewire:navigating", () => {
    hasNavigated = true;
    destroyAnimatedLogos();
});
document.addEventListener("livewire:navigated", initializeAnimatedLogos);
