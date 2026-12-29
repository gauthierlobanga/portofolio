import "@fontsource-variable/geist/wght.css";
import "@fontsource-variable/geist-mono/wght.css";

let workWithUsStepObserver;
let workWithUsScrollHandler;
const copyStatusTimeouts = new WeakMap();

const activateWorkWithUsStep = (root, stepName) => {
    root.querySelectorAll("[data-work-step-link]").forEach((link) => {
        const isCurrentStep = link.dataset.workStepLink === stepName;

        if (isCurrentStep) {
            link.setAttribute("aria-current", "step");
        } else {
            link.removeAttribute("aria-current");
        }
    });
};

const initializeWorkWithUsStickyNav = (root) => {
    if (workWithUsScrollHandler) {
        window.removeEventListener("scroll", workWithUsScrollHandler);
    }

    const stepNav = root.querySelector(".gd-work-with-us__step-nav");
    const form = root.querySelector("#work-with-us-form");

    if (!stepNav) return;

    let rafId = null;
    let lastStuck = null;
    let lastProgress = null;

    const updateStickyState = () => {
        rafId = null;
        const rect = stepNav.getBoundingClientRect();
        const isStuck = rect.top <= 1 && window.scrollY > 120;

        if (isStuck !== lastStuck) {
            lastStuck = isStuck;
            stepNav.dataset.stuck = isStuck ? "true" : "false";
        }

        if (form) {
            const formRect = form.getBoundingClientRect();
            const totalScrollable = Math.max(1, formRect.height - window.innerHeight * 0.45);
            const progressed = Math.min(1, Math.max(0, (80 - formRect.top) / totalScrollable)).toFixed(3);

            if (progressed !== lastProgress) {
                lastProgress = progressed;
                stepNav.style.setProperty("--gd-step-progress", progressed);
            }
        }
    };

    workWithUsScrollHandler = () => {
        if (rafId !== null) return;
        rafId = window.requestAnimationFrame(updateStickyState);
    };

    window.addEventListener("scroll", workWithUsScrollHandler, { passive: true });
    updateStickyState();
};

const initializeWorkWithUsSteps = () => {
    workWithUsStepObserver?.disconnect();

    const root = document.querySelector("[data-work-with-us-page]");

    if (!root) return;

    initializeWorkWithUsStickyNav(root);

    const sections = Array.from(root.querySelectorAll("[data-work-step-section]"));
    const links = root.querySelectorAll("[data-work-step-link]");

    if (sections.length === 0 || links.length === 0 || !("IntersectionObserver" in window)) return;

    links.forEach((link) => {
        if (link.dataset.workStepBound === "true") return;

        link.dataset.workStepBound = "true";
        link.addEventListener("click", () => activateWorkWithUsStep(root, link.dataset.workStepLink));
    });

    workWithUsStepObserver = new IntersectionObserver(
        (entries) => {
            const visibleSections = entries
                .filter((entry) => entry.isIntersecting)
                .sort((first, second) => second.intersectionRatio - first.intersectionRatio);

            if (visibleSections[0]) {
                activateWorkWithUsStep(root, visibleSections[0].target.dataset.workStepSection);
            }
        },
        { rootMargin: "-16% 0px -68% 0px", threshold: [0, 0.1, 0.35, 0.6] },
    );

    sections.forEach((section) => workWithUsStepObserver.observe(section));
};

const writeClipboardText = async (text) => {
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(text);

        return;
    }

    const temporaryInput = document.createElement("textarea");
    temporaryInput.value = text;
    temporaryInput.setAttribute("readonly", "");
    temporaryInput.style.position = "fixed";
    temporaryInput.style.opacity = "0";
    document.body.append(temporaryInput);
    temporaryInput.select();

    const wasCopied = document.execCommand("copy");
    temporaryInput.remove();

    if (!wasCopied) throw new Error("Clipboard access is unavailable.");
};

document.addEventListener("click", async (event) => {
    const button = event.target.closest("[data-copy-summary]");

    if (!button) return;

    const label = button.querySelector("[data-copy-label]");
    const status = button.parentElement.querySelector("[data-copy-status]");

    try {
        await writeClipboardText(button.dataset.summary ?? "");

        if (label) label.textContent = button.dataset.copiedLabel;
        if (status) status.textContent = button.dataset.copiedStatus;
    } catch {
        if (label) label.textContent = button.dataset.failedLabel;
        if (status) status.textContent = button.dataset.failedStatus;
    }

    window.clearTimeout(copyStatusTimeouts.get(button));
    copyStatusTimeouts.set(
        button,
        window.setTimeout(() => {
            if (label) label.textContent = button.dataset.defaultLabel;
            if (status) status.textContent = "";
        }, 2600),
    );
});

initializeWorkWithUsSteps();
document.addEventListener("livewire:navigated", initializeWorkWithUsSteps);
