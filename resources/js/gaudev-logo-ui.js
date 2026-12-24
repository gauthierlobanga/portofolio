import { animateGaudevLogo } from "./gaudev-logo-animation";

const initializedLogos = new WeakMap();
let hasNavigated = false;

const destroyAnimatedLogos = () => {
    document.querySelectorAll("[data-gaudev-logo]").forEach((svg) => {
        const animation = initializedLogos.get(svg);

        if (animation) {
            animation.destroy();
            initializedLogos.delete(svg);
        }
    });
};

const initializeAnimatedLogos = () => {
    document.querySelectorAll("[data-gaudev-logo]").forEach((svg) => {
        if (initializedLogos.has(svg)) {
            return;
        }

        const animation = animateGaudevLogo(svg, {
            intro: hasNavigated ? "none" : svg.dataset.gvIntro || "load",
        });

        if (animation) {
            initializedLogos.set(svg, animation);
        }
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
