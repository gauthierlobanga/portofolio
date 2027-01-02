import intersect from "@alpinejs/intersect";
import { Livewire, Alpine } from "../../vendor/livewire/livewire/dist/livewire.esm";
// Import flowbite locally (avoid CDN / tracking prevention issues)
import "flowbite";
import autoAnimate from "@formkit/auto-animate";
import "./gaudev-logo-ui";
import "./announcement-countdown";
import "./portfolio-analytics-telemetry";
import "./push-notifications";
import "./submission-code-viewer";
import "./rich-code-blocks";
import "./brief-rich-editor";
import "./google-analytics";
import "./hero-pointer-glow";
import { registerAssistantRobotMotion } from "./assistant-robot-motion";
import { registerHeroSvgMotion } from "./hero-svg-motion";
import { registerTestimonialsCarousel } from "./testimonials-carousel";

let gsap;
let ScrollTrigger;
let SplitText;
let gsapPromise;

const gsapFeatureSelector = [
    ".gsap-hero-reveal",
    "[data-hero-svg-motion]",
    "[data-assistant-robot]",
    '[x-data*="buttonAnimation"]',
    '[x-data*="buttonTextReveal"]',
    '[x-data*="rotatingBadge"]',
    '[x-data*="testimonialsCarousel"]',
    '[x-data*="teamMemberGrid"]',
    '[x-data*="HeroReveal"]',
    '[x-data*="heroImageReveal"]',
    '[x-data*="homeHeroReveal"]',
    '[x-data*="aboutHeroReveal"]',
    '[x-data*="aboutQuoteReveal"]',
    '[x-data*="serviceHeroReveal"]',
    '[x-data*="projectShowHeroReveal"]',
    '[x-data*="animatedStat"]',
].join(", ");

const pageHasGsapFeatures = () =>
    document.querySelector(gsapFeatureSelector) !== null;

const canRunGsap = () =>
    window.matchMedia("(min-width: 768px) and (prefers-reduced-motion: no-preference)").matches;

const loadGsap = () => {
    if (!canRunGsap()) {
        return Promise.resolve(null);
    }

    gsapPromise ??= new Promise((resolve, reject) => {
        const importGsap = () => {
            Promise.all([
                import("gsap"),
                import("gsap/ScrollTrigger"),
                import("gsap/ScrollToPlugin"),
                import("gsap/SplitText"),
            ])
                .then(([gsapModule, scrollTriggerModule, scrollToModule, splitTextModule]) => {
                    gsap = gsapModule.gsap;
                    ScrollTrigger = scrollTriggerModule.ScrollTrigger;
                    SplitText = splitTextModule.SplitText;

                    gsap.registerPlugin(
                        ScrollTrigger,
                        scrollToModule.ScrollToPlugin,
                        SplitText,
                    );

                    globalThis.gsap = gsap;
                    globalThis.ScrollTrigger = ScrollTrigger;
                    globalThis.SplitText = SplitText;
                    window.gsap = gsap;
                    window.ScrollTrigger = ScrollTrigger;
                    window.SplitText = SplitText;

                    resolve(gsap);
                })
                .catch(reject);
        };

        const loadWhenIdle = () => {
            if (typeof window.requestIdleCallback === "function") {
                window.requestIdleCallback(importGsap, { timeout: 1500 });
            } else {
                window.setTimeout(importGsap, 250);
            }
        };

        if (document.readyState === "complete") {
            loadWhenIdle();
        } else {
            window.addEventListener("load", loadWhenIdle, { once: true });
        }
    }).catch((error) => {
        gsapPromise = undefined;
        throw error;
    });

    return gsapPromise;
};

const gsapFeaturesReady = pageHasGsapFeatures()
    && canRunGsap()
    ? loadGsap()
    : Promise.resolve();

const currentRouteName = document.querySelector('meta[name="portfolio-analytics-route"]')?.content ?? "";
const isDashboardRoute = /^(dashboard|trainer|learning|assessments)(?:\.|$)/i.test(currentRouteName)
    || currentRouteName === "formations.suivi";
const chartFeatureImports = [];

if (isDashboardRoute || document.querySelector("[data-learning-dashboard-charts], [data-trainer-dashboard-charts]")) {
    chartFeatureImports.push(
        import("./learner-dashboard-charts"),
        import("./trainer-reviewed-submissions-charts"),
    );
}

if (document.querySelector("[data-correction-chart-page]")) {
    chartFeatureImports.push(import("./portfolio-analytics-charts"));
}

if (currentRouteName.includes("portfolio-analytics") || document.querySelector("[data-portfolio-analytics-page]")) {
    chartFeatureImports.push(import("./portfolio-analytics-charts"));
}

const chartFeaturesReady = Promise.all(chartFeatureImports);

document.addEventListener("livewire:navigated", () => {
    if (document.querySelector("[data-learning-dashboard-charts]")) {
        import("./learner-dashboard-charts").catch((error) => {
            console.error("GauDev: impossible de charger les graphiques des formations suivies.", error);
        });
    }

    if (document.querySelector("[data-trainer-dashboard-charts]")) {
        import("./trainer-reviewed-submissions-charts").catch((error) => {
            console.error("GauDev: impossible de charger les graphiques formateur.", error);
        });
    }

    if (document.querySelector("[data-correction-chart-page]")) {
        import("./portfolio-analytics-charts").catch((error) => {
            console.error("GauDev: impossible de charger les graphiques des corrections.", error);
        });
    }
});

const profileMenuScrollSnapshots = new WeakMap();

const captureProfileMenuScroll = (trigger) => {
    const dropdown = trigger.closest("[data-flux-dropdown]");

    if (!dropdown) return null;

    const scrollContainers = [...document.querySelectorAll("body *")]
        .filter((element) => {
            const style = window.getComputedStyle(element);
            const canScrollY = ["auto", "scroll", "overlay"].includes(style.overflowY);
            const canScrollX = ["auto", "scroll", "overlay"].includes(style.overflowX);

            return (canScrollY && element.scrollHeight > element.clientHeight + 1)
                || (canScrollX && element.scrollWidth > element.clientWidth + 1);
        })
        .map((element) => ({ element, top: element.scrollTop, left: element.scrollLeft }));

    const snapshot = {
        dropdown,
        windowX: window.scrollX,
        windowY: window.scrollY,
        documentElement: document.documentElement,
        documentTop: document.documentElement.scrollTop,
        documentLeft: document.documentElement.scrollLeft,
        bodyTop: document.body.scrollTop,
        bodyLeft: document.body.scrollLeft,
        scrollContainers,
    };

    profileMenuScrollSnapshots.set(dropdown, snapshot);

    window.setTimeout(() => {
        if (profileMenuScrollSnapshots.get(dropdown) === snapshot) {
            profileMenuScrollSnapshots.delete(dropdown);
        }
    }, 500);

    return snapshot;
};

const restoreProfileMenuScroll = (snapshot) => {
    if (!snapshot.dropdown.isConnected) return;

    if (window.scrollX !== snapshot.windowX || window.scrollY !== snapshot.windowY) {
        window.scrollTo({ left: snapshot.windowX, top: snapshot.windowY, behavior: "instant" });
    }

    if (snapshot.documentElement.scrollTop !== snapshot.documentTop) {
        snapshot.documentElement.scrollTop = snapshot.documentTop;
    }

    if (snapshot.documentElement.scrollLeft !== snapshot.documentLeft) {
        snapshot.documentElement.scrollLeft = snapshot.documentLeft;
    }

    if (document.body.scrollTop !== snapshot.bodyTop) document.body.scrollTop = snapshot.bodyTop;
    if (document.body.scrollLeft !== snapshot.bodyLeft) document.body.scrollLeft = snapshot.bodyLeft;

    snapshot.scrollContainers.forEach(({ element, top, left }) => {
        if (!element.isConnected) return;
        if (element.scrollTop !== top) element.scrollTop = top;
        if (element.scrollLeft !== left) element.scrollLeft = left;
    });
};

const settleProfileMenuScroll = (snapshot) => {
    if (!snapshot) return;

    const restore = () => restoreProfileMenuScroll(snapshot);

    window.requestAnimationFrame(() => {
        restore();
        window.requestAnimationFrame(restore);
    });
};

document.addEventListener("click", (event) => {
    if (!(event.target instanceof Element)) return;

    const trigger = event.target.closest("[data-profile-menu-trigger]");

    if (trigger) settleProfileMenuScroll(captureProfileMenuScroll(trigger));
}, true);

document.addEventListener("keydown", (event) => {
    if (!(event.target instanceof Element)) return;

    const trigger = event.target.closest("[data-profile-menu-trigger]");
    const menu = event.target.closest("[data-flux-menu]");
    const dropdown = menu?.closest("[data-flux-dropdown]");
    const activeTrigger = trigger ?? dropdown?.querySelector("[data-profile-menu-trigger]");
    const opensOrClosesMenu = trigger && ["Enter", " ", "ArrowDown"].includes(event.key);
    const closesMenu = menu && ["Escape", "Esc"].includes(event.key);

    if (activeTrigger && (opensOrClosesMenu || closesMenu)) {
        settleProfileMenuScroll(captureProfileMenuScroll(activeTrigger));
    }
}, true);

document.addEventListener("focusin", (event) => {
    if (!(event.target instanceof Element)) return;

    const menu = event.target.closest("[data-flux-menu]");
    const dropdown = menu?.closest("[data-flux-dropdown]");
    const snapshot = dropdown ? profileMenuScrollSnapshots.get(dropdown) : null;

    if (snapshot) settleProfileMenuScroll(snapshot);
}, true);

document.addEventListener("toggle", (event) => {
    if (!(event.target instanceof Element)) return;

    const dropdown = event.target.closest("[data-flux-dropdown]");
    const snapshot = dropdown ? profileMenuScrollSnapshots.get(dropdown) : null;

    if (snapshot) settleProfileMenuScroll(snapshot);
}, true);

const loadWorkWithUsFonts = () => {
    if (!document.querySelector("[data-work-with-us-page]")) return;

    import("./pages/work-with-us-fonts").catch((error) => {
        console.error("Unable to load the work-with-us fonts.", error);
    });
};

loadWorkWithUsFonts();
document.addEventListener("livewire:navigated", loadWorkWithUsFonts);

// Livewire 4 fournit son propre Alpine. Démarrer ce bundle après Flux permet
// d'enregistrer les composants et plugins avant l'initialisation d'Alpine.
window.Alpine = Alpine;

globalThis.autoAnimate = globalThis.autoAnimate || autoAnimate;

const userPrefersReducedMotion = () =>
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

window.addEventListener("learning-release-tour-target", (event) => {
    const targetName = event.detail?.target;

    if (typeof targetName !== "string" || targetName.length === 0) return;

    const target = Array.from(document.querySelectorAll("[data-tour]")).find(
        (element) => element.dataset.tour === targetName,
    );

    if (!target) {
        Livewire.dispatch("learning-release-tour-target-missing");

        return;
    }

    target.scrollIntoView({
        block: "center",
        inline: "nearest",
        behavior: userPrefersReducedMotion() ? "auto" : "smooth",
    });
    target.classList.add("learning-release-tour-target");

    if (target.matches("button, a, input, select, textarea, [tabindex]:not([tabindex='-1'])")) {
        target.focus({ preventScroll: true });
    }

    window.setTimeout(() => {
        target.classList.remove("learning-release-tour-target");
    }, 2200);
});

const refreshLearningReleaseGuide = () => {
    if (!document.querySelector(".learning-release-guide")) {
        return;
    }

    Livewire.dispatch("learning-release-guide-refresh");
};

document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") {
        refreshLearningReleaseGuide();
    }
});

document.addEventListener("livewire:navigated", refreshLearningReleaseGuide);

const ensureMainContentSkipTarget = () => {
    const mainContent =
        document.querySelector("[data-flux-main]") ||
        document.querySelector("main");

    if (!mainContent) return;

    mainContent.id = "main-content";
    mainContent.tabIndex = -1;
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", ensureMainContentSkipTarget, {
        once: true,
    });
} else {
    ensureMainContentSkipTarget();
}

document.addEventListener("livewire:navigated", ensureMainContentSkipTarget);

if (typeof window !== "undefined") {
    window.autoAnimate = window.autoAnimate || autoAnimate;
    window.loadApexCharts = window.loadApexCharts || (() => {
        let apexChartsPromise;

        return (callback) => {
            apexChartsPromise ??= import("apexcharts").then(({ default: ApexCharts }) => {
                window.ApexCharts = window.ApexCharts || ApexCharts;

                return window.ApexCharts;
            });

            if (typeof callback === "function") {
                apexChartsPromise.then(callback);
            }

            return apexChartsPromise;
        };
    })();
}

// Le plugin Intersect doit être enregistré sur l'instance Alpine de Livewire.
// alpine:init est le bon moment : Alpine est prêt mais pas encore démarré.
document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    // Plugin Intersect (x-intersect)
    Alpine.plugin(intersect);
    registerAssistantRobotMotion(Alpine, loadGsap);
    registerHeroSvgMotion(Alpine, loadGsap);
    registerTestimonialsCarousel(Alpine, loadGsap);

    const installReminderStorageKey = "gaudev:pwa-install-reminder";
    const installReminderDailyLimit = 6;
    const installReminderCooldownMs = 4 * 60 * 60 * 1000;
    const installReminderInitialDelayMs = 2200;

    Alpine.data("pwaStatus", () => ({
        offline: !navigator.onLine,
        installAvailable: false,
        iosInstallAvailable: false,
        installCardVisible: false,
        installCardTimer: null,
        displayModeQuery: null,
        displayModeChangeHandler: null,
        installDialogOpen: false,
        installError: false,
        isInstalled: false,
        installReminderDailyLimit,
        updateAvailable: false,
        installPrompt: null,
        waitingWorker: null,
        init() {
            this.isInstalled = this.isStandalone();
            this.updateIosInstallState();
            this.displayModeQuery = window.matchMedia("(display-mode: standalone)");
            this.displayModeChangeHandler = (event) => {
                if (event.matches) this.markInstalled();
            };
            this.displayModeQuery.addEventListener?.("change", this.displayModeChangeHandler);
            if (this.iosInstallAvailable) this.scheduleInstallCard();
            window.addEventListener("online", () => {
                this.offline = false;
            });
            window.addEventListener("offline", () => {
                this.offline = true;
            });
            window.addEventListener("beforeinstallprompt", (event) => {
                event.preventDefault();
                if (this.isInstalled || this.isStandalone()) {
                    this.markInstalled();
                    return;
                }
                this.installPrompt = event;
                this.iosInstallAvailable = false;
                this.installAvailable = true;
                this.scheduleInstallCard();
            });
            window.addEventListener("appinstalled", () => {
                this.markInstalled();
            });

            if ("serviceWorker" in navigator) {
                navigator.serviceWorker.register("/sw.js")
                    .then((registration) => {
                        if (registration.waiting) {
                            this.waitingWorker = registration.waiting;
                            this.updateAvailable = true;
                        }
                        registration.addEventListener("updatefound", () => {
                            const worker = registration.installing;
                            if (!worker) return;
                            worker.addEventListener("statechange", () => {
                                if (worker.state === "installed" && navigator.serviceWorker.controller) {
                                    this.waitingWorker = worker;
                                    this.updateAvailable = true;
                                }
                            });
                        });
                    })
                    .catch((error) => {
                        console.error("GauDev PWA: service worker registration failed.", error);
                    });

                navigator.serviceWorker.addEventListener("controllerchange", () => {
                    window.location.reload();
                });
            }
        },
        destroy() {
            this.clearInstallCardTimer();
            if (this.installCardVisible) window.__gaudevPwaInstallReminderVisible = false;
            this.displayModeQuery?.removeEventListener?.("change", this.displayModeChangeHandler);
        },
        isStandalone() {
            return window.matchMedia?.("(display-mode: standalone)").matches === true
                || window.navigator.standalone === true;
        },
        markInstalled() {
            window.__gaudevPwaInstallReminderVisible = false;
            this.isInstalled = true;
            this.installAvailable = false;
            this.iosInstallAvailable = false;
            this.installCardVisible = false;
            this.installPrompt = null;
            this.clearInstallCardTimer();
            this.closeInstallDialog();
        },
        updateIosInstallState() {
            const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
            this.iosInstallAvailable =
                isIos
                && !this.installAvailable
                && !this.isInstalled
                && !this.isStandalone();
        },
        scheduleInstallCard() {
            this.clearInstallCardTimer();
            this.installCardVisible = false;
            if (this.isInstalled || this.isStandalone() || (!this.installAvailable && !this.iosInstallAvailable)) return;

            const reminderState = this.getInstallReminderState();
            const now = Date.now();
            const nextLocalDay = new Date();
            nextLocalDay.setHours(24, 0, 0, 0);
            const untilNextDay = nextLocalDay.getTime() - now;
            const cooldownRemaining = Math.max(0, installReminderCooldownMs - (now - reminderState.lastShownAt));
            const delay = reminderState.count >= this.installReminderDailyLimit
                ? untilNextDay + installReminderInitialDelayMs
                : Math.max(installReminderInitialDelayMs, Math.min(cooldownRemaining, untilNextDay + installReminderInitialDelayMs));

            this.installCardTimer = window.setTimeout(() => {
                const currentState = this.getInstallReminderState();
                const canShowToday = currentState.count < this.installReminderDailyLimit;
                const anotherReminderIsVisible = window.__gaudevPwaInstallReminderVisible === true;
                this.installCardVisible = !anotherReminderIsVisible
                    && canShowToday
                    && !this.isInstalled
                    && !this.isStandalone()
                    && (this.installAvailable || this.iosInstallAvailable);
                if (this.installCardVisible) {
                    window.__gaudevPwaInstallReminderVisible = true;
                    this.recordInstallReminderShown(currentState);
                } else if (this.isStandalone()) {
                    this.markInstalled();
                }
                this.installCardTimer = null;
            }, delay);
        },
        getLocalDayKey() {
            const today = new Date();
            const year = today.getFullYear();
            const month = String(today.getMonth() + 1).padStart(2, "0");
            const day = String(today.getDate()).padStart(2, "0");

            return `${year}-${month}-${day}`;
        },
        getInstallReminderState() {
            const today = this.getLocalDayKey();
            let storedState = null;

            try {
                const storedValue = window.localStorage.getItem(installReminderStorageKey);
                storedState = storedValue ? JSON.parse(storedValue) : null;
            } catch {
                storedState = window.__gaudevPwaInstallReminderFallback;
            }

            if (storedState?.date === today) {
                return {
                    date: today,
                    count: Number.isFinite(storedState.count) ? Math.max(0, storedState.count) : 0,
                    lastShownAt: Number.isFinite(storedState.lastShownAt) ? storedState.lastShownAt : 0,
                };
            }

            const fallbackState = window.__gaudevPwaInstallReminderFallback;
            if (fallbackState?.date === today) return fallbackState;

            return { date: today, count: 0, lastShownAt: 0 };
        },
        recordInstallReminderShown(previousState) {
            const nextState = {
                date: this.getLocalDayKey(),
                count: previousState.count + 1,
                lastShownAt: Date.now(),
            };

            try {
                window.localStorage.setItem(installReminderStorageKey, JSON.stringify(nextState));
            } catch {
                window.__gaudevPwaInstallReminderFallback = nextState;
            }
        },
        clearInstallCardTimer() {
            if (this.installCardTimer === null) return;

            window.clearTimeout(this.installCardTimer);
            this.installCardTimer = null;
        },
        openInstallDialog() {
            if (this.isInstalled || this.isStandalone()) {
                this.markInstalled();
                return;
            }

            this.installError = false;
            this.installDialogOpen = true;
            this.$nextTick(() => {
                const dialog = this.$refs.installDialog;

                if (dialog && !dialog.open && typeof dialog.showModal === "function") {
                    dialog.showModal();
                }
            });
        },
        closeInstallDialog() {
            const dialog = this.$refs.installDialog;

            if (dialog?.open && typeof dialog.close === "function") {
                dialog.close();
            }

            this.installDialogOpen = false;
        },
        async installApplication() {
            if (this.isInstalled || this.isStandalone()) {
                this.markInstalled();
                return;
            }

            if (!this.installPrompt) {
                this.installError = true;

                return;
            }

            const installPrompt = this.installPrompt;
            this.installPrompt = null;

            try {
                await installPrompt.prompt();
                await installPrompt.userChoice;
                this.installAvailable = false;
                this.closeInstallDialog();
            } catch (error) {
                console.error("GauDev PWA: unable to open the browser installation prompt.", error);
                this.installAvailable = false;
                this.installError = true;
            }
        },
        dismissInstall() {
            this.clearInstallCardTimer();
            window.__gaudevPwaInstallReminderVisible = false;
            this.installCardVisible = false;
            this.scheduleInstallCard();
        },
        applyUpdate() {
            if (!this.waitingWorker) {
                window.location.reload();
                return;
            }
            this.waitingWorker.postMessage({ type: "SKIP_WAITING" });
        },
    }));

    Alpine.data("campusPrivateConversation", (config) => ({
        channel: null,
        typing: false,
        typingStopTimer: null,
        typingIndicatorTimer: null,
        viewOnceImageUrl: null,
        viewOnceOpen: false,
        viewOnceError: "",
        pressTimer: null,
        swipeStartX: 0,
        swipeStartY: 0,
        selectedMessageIds: [],
        mediaRecorder: null,
        voiceChunks: [],
        voiceStream: null,
        voiceSeconds: 0,
        voiceTimer: null,
        online: navigator.onLine,
        queueOfflineMessage(text) {
            const value = String(text ?? "").trim();
            if (!value) return;
            const key = "gaudev-campus-offline-message-queue";
            const queue = JSON.parse(window.localStorage.getItem(key) || "[]");
            queue.push({ text: value, createdAt: new Date().toISOString() });
            window.localStorage.setItem(key, JSON.stringify(queue.slice(-50)));
            this.haptic("light");
        },
        async flushOfflineQueue() {
            const key = "gaudev-campus-offline-message-queue";
            const queue = JSON.parse(window.localStorage.getItem(key) || "[]");
            if (queue.length === 0) return;
            for (const item of queue) {
                this.$wire.messageBody = String(item.text ?? "");
                await this.$nextTick();
                await this.$wire.sendMessage();
            }
            window.localStorage.removeItem(key);
            this.haptic("success");
        },
        async toggleVoiceRecording() {
            if (this.mediaRecorder?.state === "recording") {
                this.mediaRecorder.stop();
                window.clearInterval(this.voiceTimer);
                this.haptic("success");
                return;
            }

            if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === "undefined") return;

            try {
                this.voiceStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.voiceChunks = [];
                this.voiceSeconds = 0;
                this.mediaRecorder = new MediaRecorder(this.voiceStream);
                this.mediaRecorder.addEventListener("dataavailable", (event) => {
                    if (event.data.size > 0) this.voiceChunks.push(event.data);
                });
                this.mediaRecorder.addEventListener("stop", () => {
                    const blob = new Blob(this.voiceChunks, { type: this.mediaRecorder?.mimeType || "audio/webm" });
                    const extension = blob.type.includes("mp4") ? "m4a" : "webm";
                    const file = new File([blob], `message-vocale-${Date.now()}.${extension}`, { type: blob.type });
                    const transfer = new DataTransfer();
                    transfer.items.add(file);
                    const input = document.querySelector("#campus-private-message-voice");
                    if (input) {
                        input.files = transfer.files;
                        input.dispatchEvent(new Event("change", { bubbles: true }));
                    }
                    this.voiceStream?.getTracks().forEach((track) => track.stop());
                    this.voiceStream = null;
                });
                this.mediaRecorder.start();
                this.voiceTimer = window.setInterval(() => {
                    this.voiceSeconds++;
                    if (this.voiceSeconds >= 300) this.toggleVoiceRecording();
                }, 1000);
                this.haptic("light");
            } catch {
                this.voiceStream?.getTracks().forEach((track) => track.stop());
                this.voiceStream = null;
            }
        },
        haptic(pattern = "light") {
            if (!("vibrate" in navigator) || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
            const patterns = {
                light: 12,
                success: [10, 35, 10],
                danger: [18, 45, 18],
                select: 8,
            };
            navigator.vibrate(patterns[pattern] ?? 12);
        },
        beginLongPress(messageId) {
            window.clearTimeout(this.pressTimer);
            this.pressTimer = window.setTimeout(() => {
                this.haptic("select");
                this.$wire.enterSelectionMode(messageId);
            }, 520);
        },
        cancelLongPress() {
            window.clearTimeout(this.pressTimer);
        },
        beginSwipe(event) {
            this.swipeStartX = event.changedTouches?.[0]?.clientX ?? event.clientX ?? 0;
            this.swipeStartY = event.changedTouches?.[0]?.clientY ?? event.clientY ?? 0;
        },
        completeSwipe(event, messageId) {
            const endX = event.changedTouches?.[0]?.clientX ?? event.clientX ?? this.swipeStartX;
            const endY = event.changedTouches?.[0]?.clientY ?? event.clientY ?? this.swipeStartY;
            if (Math.abs(endY - this.swipeStartY) > 28) return;
            if (endX - this.swipeStartX > 72) {
                this.haptic("light");
                this.$wire.replyToMessage(messageId);
            }
        },
        async copyMessage(text) {
            try {
                await navigator.clipboard.writeText(text);
                this.haptic("success");
            } catch {
                return;
            }
        },
        async shareMessage(text) {
            if (navigator.share) {
                try {
                    await navigator.share({ text });
                    this.haptic("success");
                } catch {
                    return;
                }
            } else {
                await this.copyMessage(text);
            }
        },
        init() {
            window.addEventListener("online", () => {
                this.online = true;
                this.haptic("success");
                this.flushOfflineQueue();
            });
            window.addEventListener("offline", () => {
                this.online = false;
                this.haptic("light");
            });
            window.addEventListener("campus-private-export-messages", (event) => {
                const detail = event.detail ?? {};
                const blob = new Blob([String(detail.text ?? "")], { type: "text/plain;charset=utf-8" });
                const url = URL.createObjectURL(blob);
                const anchor = document.createElement("a");
                anchor.href = url;
                anchor.download = String(detail.filename ?? "conversation.txt");
                document.body.appendChild(anchor);
                anchor.click();
                anchor.remove();
                URL.revokeObjectURL(url);
            });
            window.addEventListener("campus-private-selection-haptic", (event) => {
                this.haptic(event.detail?.pattern ?? "success");
            });

            if (!window.Echo || !config.channel) return;

            this.channel = window.Echo.private(config.channel);
            this.channel.listenForWhisper("typing", (payload) => {
                if (String(payload?.user_id ?? "") === String(config.userId ?? "")) return;

                this.typing = true;
                window.clearTimeout(this.typingIndicatorTimer);
                this.typingIndicatorTimer = window.setTimeout(() => {
                    this.typing = false;
                }, 1800);
            });
            this.channel.listenForWhisper("typing-stopped", () => {
                this.typing = false;
                window.clearTimeout(this.typingIndicatorTimer);
            });
        },
        broadcastTyping() {
            if (!this.channel) return;

            this.channel.whisper("typing", { user_id: String(config.userId ?? "") });
            window.clearTimeout(this.typingStopTimer);
            this.typingStopTimer = window.setTimeout(() => this.stopTyping(), 1200);
        },
        stopTyping() {
            window.clearTimeout(this.typingStopTimer);
            if (this.channel) {
                this.channel.whisper("typing-stopped", { user_id: String(config.userId ?? "") });
            }
        },
        insertEmoji(emoji) {
            const textarea = this.$refs.messageInput;
            if (!textarea || typeof emoji !== "string") return;

            const currentValue = textarea.value ?? "";
            const start = textarea.selectionStart ?? currentValue.length;
            const end = textarea.selectionEnd ?? start;
            const nextValue = `${currentValue.slice(0, start)}${emoji}${currentValue.slice(end)}`;
            const cursorPosition = start + emoji.length;

            textarea.value = nextValue;
            textarea.setSelectionRange(cursorPosition, cursorPosition);
            textarea.dispatchEvent(new InputEvent("input", {
                bubbles: true,
                inputType: "insertText",
                data: emoji,
            }));
            this.$wire.messageBody = nextValue;
            this.$nextTick(() => textarea.focus({ preventScroll: true }));
        },
        async openViewOnce(url) {
            if (!url) return;

            this.viewOnceError = "";
            try {
                const response = await fetch(url, {
                    method: "POST",
                    headers: {
                        Accept: "image/*",
                        ...(config.csrfToken ? { "X-CSRF-TOKEN": config.csrfToken } : {}),
                    },
                    credentials: "same-origin",
                });

                if (!response.ok) {
                    this.viewOnceError = response.status === 410
                        ? config.viewOnceExpired
                        : config.viewOnceDenied;
                    return;
                }

                this.closeViewOnce();
                this.viewOnceImageUrl = URL.createObjectURL(await response.blob());
                this.viewOnceOpen = true;
            } catch {
                this.viewOnceError = config.viewOnceConnection;
            }
        },
        closeViewOnce() {
            if (this.viewOnceImageUrl) {
                URL.revokeObjectURL(this.viewOnceImageUrl);
            }

            this.viewOnceImageUrl = null;
            this.viewOnceOpen = false;
        },
        destroy() {
            this.stopTyping();
            window.clearTimeout(this.typingIndicatorTimer);
            this.closeViewOnce();
            if (this.channel && window.Echo) {
                window.Echo.leave(config.channel);
            }
        },
    }));

    Alpine.data("liveNotificationAlert", (config) => ({
        notification: null,
        dismissTimer: null,
        duration: 8000,
        remaining: 8000,
        startedAt: null,
        pauses: [],
        init() {
            const dismissedNotificationId = window.sessionStorage.getItem("gaudev-pending-notification");
            const initialNotification = config.initialNotification;

            if (typeof initialNotification?.id !== "string" || dismissedNotificationId === initialNotification.id) return;

            this.show(initialNotification);
        },
        receive(notification) {
            if (!notification || typeof notification.id !== "string") return;
            if (this.notification?.id === notification.id) return;

            this.show({
                id: notification.id,
                title: String(notification.title ?? config.genericTitle),
                message: String(notification.message ?? config.genericMessage),
                url: typeof notification.url === "string" ? notification.url : null,
            });
        },
        show(notification) {
            window.clearTimeout(this.dismissTimer);
            const title = String(notification.title ?? config.genericTitle);
            const message = String(notification.message ?? config.genericMessage);
            this.duration = Math.min(12000, Math.max(6000, (title.length + message.length) * 70));
            this.remaining = this.duration;
            this.pauses = [];
            this.notification = { ...notification, title, message, duration: this.duration };
            window.sessionStorage.setItem("gaudev-pending-notification", notification.id);
            this.scheduleDismiss();
        },
        scheduleDismiss() {
            if (!this.notification || this.pauses.length > 0) return;

            this.startedAt = Date.now();
            this.dismissTimer = window.setTimeout(() => this.dismiss(), this.remaining);
        },
        pause(reason) {
            if (!this.notification || this.pauses.includes(reason)) return;

            this.pauses.push(reason);

            if (this.dismissTimer !== null) {
                window.clearTimeout(this.dismissTimer);
                this.remaining = Math.max(0, this.remaining - (Date.now() - this.startedAt));
                this.dismissTimer = null;
            }
        },
        resume(reason) {
            this.pauses = this.pauses.filter((pauseReason) => pauseReason !== reason);

            if (this.pauses.length === 0 && this.dismissTimer === null) this.scheduleDismiss();
        },
        dismiss() {
            window.clearTimeout(this.dismissTimer);
            this.dismissTimer = null;

            if (this.notification?.id) {
                window.sessionStorage.setItem("gaudev-pending-notification", this.notification.id);
            }

            this.notification = null;
        },
        visited(notificationId) {
            if (!notificationId || this.notification?.id !== String(notificationId)) return;

            window.clearTimeout(this.dismissTimer);
            this.dismissTimer = null;
            window.sessionStorage.removeItem("gaudev-pending-notification");
            this.notification = null;
        },
        open() {
            if (!this.notification?.id) return;

            window.clearTimeout(this.dismissTimer);
            this.dismissTimer = null;
            window.sessionStorage.removeItem("gaudev-pending-notification");

            const target = this.notification.url
                ?? config.urlTemplate.replace("NOTIFICATION_ID_PLACEHOLDER", encodeURIComponent(this.notification.id));

            try {
                const destination = new URL(target, window.location.origin);
                if (destination.origin !== window.location.origin) return;

                window.location.assign(destination.href);
            } catch {
                return;
            }
        },
        destroy() {
            window.clearTimeout(this.dismissTimer);
        },
    }));

    // Extension autoAnimate
    Alpine.autoAnimate = Alpine.autoAnimate || autoAnimate;
});

// ---------- Livewire scroll-lock (préserve la position au filtre/tri) ----------
// Active uniquement sur les pages ayant un élément [data-preserve-scroll].
// Sauvegarde la position avant le commit et remet à zéro l'axe horizontal sur l'analytics.
(() => {
    let savedY = null;
    let savedX = null;
    let resetHorizontalScroll = false;
    let active = false;

    document.addEventListener("livewire:init", () => {
        Livewire.hook(
            "commit",
            ({ component, commit, respond, succeed, fail }) => {
                // Déclenche seulement si la page a déclaré data-preserve-scroll
                const anchor = document.querySelector("[data-preserve-scroll]");
                if (!anchor) return;

                // Sauvegarde avant le rendu
                savedY = window.scrollY;
                savedX = window.scrollX;
                resetHorizontalScroll = anchor.closest("[data-portfolio-analytics-page]") !== null;
                active = true;

                succeed(({ snapshot, effect }) => {
                    if (!active) return;
                    active = false;
                    // Restaure la position après le morph
                    requestAnimationFrame(() => {
                        window.scrollTo({ left: resetHorizontalScroll ? 0 : savedX, top: savedY, behavior: "auto" });
                        window.dispatchEvent(new Event("scroll"));
                    });
                });
            },
        );
    });
})();

// ---------- Utilitaires sécurisés ----------
const safeGsapFromTo = (target, fromVars, toVars) => {
    if (userPrefersReducedMotion() || typeof gsap === "undefined") return;
    const arr = gsap.utils
        ? gsap.utils.toArray(target)
        : Array.isArray(target)
          ? target
          : [target];
    if (!arr || arr.length === 0) return;
    gsap.fromTo(arr, fromVars, toVars);
};

const safeGsapTo = (target, vars) => {
    if (userPrefersReducedMotion() || typeof gsap === "undefined") return;
    const arr = gsap.utils
        ? gsap.utils.toArray(target)
        : Array.isArray(target)
          ? target
          : [target];
    if (!arr || arr.length === 0) return;
    gsap.to(arr, vars);
};

// ---------- Alpine.data() registrations ----------
document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    Alpine.data("buttonAnimation", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof SplitText === "undefined"
            )
                return;
            const button = this.$el.querySelector("a");
            if (!button) return;
            const textWrapper = button.querySelector("[data-text]");
            const icon = button.querySelector("[data-icon] svg");
            if (!textWrapper || !icon) return;

            const split = new SplitText(textWrapper, { type: "chars" });
            const chars = split.chars;
            const tl = gsap.timeline({ paused: true });

            // Brillance du texte
            if (chars.length > 0) {
                tl.to(
                    chars,
                    {
                        keyframes: {
                            opacity: [1, 0.4, 1],
                        },
                        duration: 0.15,
                        ease: "sine.inOut",
                        stagger: 0.02,
                    },
                    0.1,
                );
            }

            // Flèche
            tl.to(
                icon,
                {
                    keyframes: [
                        { x: 30, duration: 0.23, ease: "power2.in" },
                        { x: -30, duration: 0 },
                        { x: 0, duration: 0.23, ease: "power2.out" },
                    ],
                },
                0,
            );

            button.addEventListener("mouseenter", () => tl.play());
            button.addEventListener("mouseleave", () => tl.reverse());
        },
    }));
    // scripts pour filament / site
    // ===== Définitions pour les composants Filament =====

    // filamentSchemaComponent (utilisé par les formulaires)
    Alpine.data("filamentSchemaComponent", () => ({
        init() {
            // L'initialisation minimale requise pour éviter les erreurs
        },
    }));

    // selectFormComponent (utilisé par les champs de type Select)
    Alpine.data("selectFormComponent", (config) => ({
        state: config.state,
        init() {},
    }));

    Alpine.data("phoneInput", (config) => ({
        countries: config.countries,
        numberModel: config.numberModel,
        countryModel: config.countryModel,
        number: config.number,
        selectedIso: config.country,
        disabled: config.disabled,
        search: "",
        open: false,
        activeIndex: 0,
        get selectedCountry() {
            return this.countries.find((country) => country.iso2 === this.selectedIso) ?? this.countries[0] ?? null;
        },
        get filteredCountries() {
            const query = this.normalize(this.search.trim());
            if (!query) return this.countries;

            return this.countries.filter((country) =>
                [country.name, country.iso2, country.calling_code].some((value) =>
                    this.normalize(value).includes(query),
                ),
            );
        },
        normalize(value) {
            return String(value ?? "")
                .toLocaleLowerCase()
                .normalize("NFD")
                .replace(/[\u0300-\u036f]/g, "");
        },
        choose(country) {
            this.selectedIso = country.iso2;
            this.open = false;
            this.search = "";
            this.activeIndex = 0;
        },
        moveActive(direction) {
            const count = this.filteredCountries.length;
            if (count === 0) return;

            this.activeIndex = Math.max(0, Math.min(count - 1, this.activeIndex + direction));
            this.$nextTick(() => this.$el.querySelector('[data-phone-option-active="true"]')?.scrollIntoView({ block: "nearest" }));
        },
        openMenu() {
            if (this.disabled) return;

            this.open = true;
            this.search = "";
            const selectedIndex = this.filteredCountries.findIndex((country) => country.iso2 === this.selectedIso);
            this.activeIndex = Math.max(0, selectedIndex);
            this.$nextTick(() => this.$refs.search?.focus());
        },
    }));

    // fileUploadFormComponent (utilisé par les champs d'upload de fichiers)
    Alpine.data("fileUploadFormComponent", (config) => ({
        state: config.state,
        error: null,
        isEditorOpen: false,
        init() {},
        closeEditor() {
            this.isEditorOpen = false;
        },
    }));

    // keyValueFormComponent (utilisé par les champs clé-valeur)
    Alpine.data("keyValueFormComponent", (config) => ({
        rows: [],
        state: config.state,
        init() {},
        addRow() {
            this.rows.push({ key: "", value: "" });
            this.updateState();
        },
        updateState() {
            const obj = {};
            this.rows.forEach((row) => {
                if (row.key) obj[row.key] = row.value;
            });
            this.state = obj;
        },
        reorderRows(event) {
            // Réorganisation basique (peut être améliorée si nécessaire)
        },
    }));

    Alpine.data('codeEditor', (questionId, initialCode = '') => ({
        questionId,
        editor: null,
        initialCode,
        editorLoaded: false,
        saveTimeout: null,

        init() {
            const loadEditor = () => {
                if (! window.ace) {
                    return;
                }

                const editorId = `editor_container_${this.questionId}`;
                this.editor = window.ace.edit(editorId);
                this.editor.setTheme('ace/theme/monokai');
                this.editor.session.setMode('ace/mode/php');
                this.editor.setOptions({
                    fontSize: '14px',
                    showPrintMargin: false,
                    enableBasicAutocompletion: true,
                    enableLiveAutocompletion: true,
                });

                this.editor.setValue(this.initialCode || '', -1);
                this.editorLoaded = true;

                this.editor.getSession().on('change', () => {
                    if (this.$wire) {
                        clearTimeout(this.saveTimeout);
                        this.saveTimeout = setTimeout(() => {
                            this.$wire.set(`answers.${this.questionId}`, this.editor.getValue());
                        }, 500);
                    }
                });
            };

            if (typeof window.ace !== 'undefined') {
                loadEditor();
            } else {
                window.loadGaudevAceEditor()
                    .then(loadEditor)
                    .catch(() => console.error('Ace editor failed to load.'));
            }
        },
    }));

    // filamentSection (déjà présente, mais assurez-vous qu'elle est bien là)
    // Si elle n'existe pas, ajoutez-la :
    if (!Alpine.data("filamentSection")) {
        Alpine.data(
            "filamentSection",
            (collapsed = false, persist = false, collapseId = null) => ({
                isCollapsed: collapsed,
                init() {
                    if (persist) {
                        try {
                            const key = `section-${collapseId ?? this.$el.id}-isCollapsed`;
                            const stored = localStorage.getItem(key);
                            if (stored !== null) {
                                this.isCollapsed = stored === "true";
                            }
                            this.$watch("isCollapsed", (value) => {
                                localStorage.setItem(
                                    key,
                                    value ? "true" : "false",
                                );
                            });
                        } catch (e) {}
                    }
                },
            }),
        );
    }
    // Fin scripts pour filament / site
    Alpine.data("scrollToTop", () => ({
        show: false,
        hovering: false,
        updateVisibility: null,
        lastScrollTarget: null,
        init() {
            let scrollRaf = null;
            this.updateVisibility = (event) => {
                const eventTarget = event?.target;

                if (
                    eventTarget instanceof Element &&
                    eventTarget !== document.documentElement &&
                    eventTarget !== document.body &&
                    eventTarget.scrollTop > 0
                ) {
                    this.lastScrollTarget = eventTarget;
                }

                if (scrollRaf !== null) return;
                scrollRaf = window.requestAnimationFrame(() => {
                    scrollRaf = null;
                    const main = document.querySelector("[data-flux-main]");
                    const scrollTop = Math.max(
                        window.scrollY || 0,
                        document.documentElement.scrollTop || 0,
                        document.body.scrollTop || 0,
                        main?.scrollTop || 0,
                        this.lastScrollTarget?.isConnected
                            ? this.lastScrollTarget.scrollTop || 0
                            : 0,
                    );

                    const nextShow = scrollTop > 240;
                    if (this.show !== nextShow) {
                        this.show = nextShow;
                    }
                });
            };

            window.addEventListener("scroll", this.updateVisibility, {
                passive: true,
            });
            document.addEventListener("scroll", this.updateVisibility, {
                capture: true,
                passive: true,
            });
            this.updateVisibility();

            this.$nextTick(() => {
                const button = this.$el.querySelector("button");
                if (!button) return;

                const textWrapper = button.querySelector("[data-text]");
                const arrow = button.querySelector("svg");

                if (
                    textWrapper &&
                    arrow &&
                    !userPrefersReducedMotion() &&
                    window.matchMedia("(min-width: 640px)").matches &&
                    typeof window.SplitText !== "undefined" &&
                    typeof window.gsap !== "undefined"
                ) {
                    try {
                        const split = new window.SplitText(textWrapper, {
                            type: "chars",
                        });
                        const chars = split.chars;
                        const tl = window.gsap.timeline({ paused: true });
                        tl.to(chars, {
                            keyframes: [
                                {
                                    y: -10,
                                    opacity: 0,
                                    duration: 0.2,
                                    ease: "power2.in",
                                },
                                { y: 10, opacity: 0, duration: 0 },
                                {
                                    y: 0,
                                    opacity: 1,
                                    duration: 0.2,
                                    ease: "power2.out",
                                },
                            ],
                            stagger: 0.02,
                        });
                        tl.to(
                            arrow,
                            {
                                keyframes: [
                                    {
                                        y: -30,
                                        duration: 0.25,
                                        ease: "power2.in",
                                    },
                                    { y: 30, duration: 0 },
                                    {
                                        y: 0,
                                        duration: 0.25,
                                        ease: "power2.out",
                                    },
                                ],
                            },
                            0.1,
                        );
                        button.addEventListener("mouseenter", () => tl.play());
                        button.addEventListener("mouseleave", () =>
                            tl.reverse(),
                        );
                    } catch (e) {
                        console.warn(
                            "GSAP animation failed (scroll-to-top)",
                            e,
                        );
                    }
                }
            });
        },
        destroy() {
            if (!this.updateVisibility) return;

            window.removeEventListener("scroll", this.updateVisibility);
            document.removeEventListener("scroll", this.updateVisibility, true);
        },
        scrollToTop() {
            const behavior = userPrefersReducedMotion() ? "auto" : "smooth";
            const main = document.querySelector("[data-flux-main]");
            const scrollTargets = new Set([
                this.lastScrollTarget,
                main,
                document.scrollingElement,
                document.documentElement,
                document.body,
            ]);

            for (const target of scrollTargets) {
                if (!target) continue;

                if (target === document.body || target === document.documentElement) {
                    continue;
                }

                if (typeof target.scrollTo === "function") {
                    target.scrollTo({ top: 0, behavior });
                } else {
                    target.scrollTop = 0;
                }
            }

            window.scrollTo({ top: 0, behavior });
            this.lastScrollTarget = document.querySelector("[data-flux-main]");
        },
    }));

    Alpine.data("scrollToBottomButton", () => ({
        init() {
            this.$nextTick(() => {
                const link = this.$el; // l'élément racine est le <a>
                if (!link) return;

                const textWrapper = link.querySelector("[data-text]");
                const arrow = link.querySelector("svg");

                if (
                    !userPrefersReducedMotion() &&
                    typeof window.SplitText !== "undefined" &&
                    typeof window.gsap !== "undefined"
                ) {
                    try {
                        const split = new window.SplitText(textWrapper, {
                            type: "chars",
                        });
                        const chars = split.chars;
                        const tl = window.gsap.timeline({ paused: true });
                        // Animation vers le bas (descend puis remonte)
                        tl.to(chars, {
                            keyframes: [
                                {
                                    y: 10,
                                    opacity: 0,
                                    duration: 0.2,
                                    ease: "power2.in",
                                },
                                { y: -10, opacity: 0, duration: 0 },
                                {
                                    y: 0,
                                    opacity: 1,
                                    duration: 0.2,
                                    ease: "power2.out",
                                },
                            ],
                            stagger: 0.02,
                        });
                        tl.to(
                            arrow,
                            {
                                keyframes: [
                                    {
                                        y: 30,
                                        duration: 0.25,
                                        ease: "power2.in",
                                    },
                                    { y: -30, duration: 0 },
                                    {
                                        y: 0,
                                        duration: 0.25,
                                        ease: "power2.out",
                                    },
                                ],
                            },
                            0.1,
                        );
                        link.addEventListener("mouseenter", () => tl.play());
                        link.addEventListener("mouseleave", () => tl.reverse());
                    } catch (e) {
                        console.warn(
                            "GSAP animation failed (scroll-to-bottom button)",
                            e,
                        );
                    }
                }
            });
        },
        scrollToBottom() {
            const main = document.querySelector("[data-flux-main]");
            const mainOverflowY = main
                ? window.getComputedStyle(main).overflowY
                : "visible";
            const mainOwnsScroll =
                main &&
                ["auto", "scroll", "overlay"].includes(mainOverflowY) &&
                main.scrollHeight > main.clientHeight;
            const scrollTarget = mainOwnsScroll
                ? main
                : document.scrollingElement || document.documentElement;

            scrollTarget.scrollTo({
                top: scrollTarget.scrollHeight,
                behavior: userPrefersReducedMotion() ? "auto" : "smooth",
            });
        },
    }));

    Alpine.data("pageProgress", () => ({
        progress: 0,
        init() {
            const updateProgress = () => {
                const scrollTop = window.scrollY || 0;
                const docHeight =
                    document.documentElement.scrollHeight - window.innerHeight;
                this.progress =
                    docHeight > 0
                        ? Math.min(100, (scrollTop / docHeight) * 100)
                        : 0;
            };

            window.addEventListener("scroll", updateProgress, {
                passive: true,
            });
            updateProgress();
        },
    }));

    Alpine.data("progressReveal", (targetValue = 0) => ({
        target: Math.min(100, Math.max(0, Number(targetValue) || 0)),
        visible: false,
        init() {
            this.visible = userPrefersReducedMotion();
        },
        reveal() {
            this.visible = true;
        },
        get animatedWidth() {
            return `${this.visible ? this.target : 0}%`;
        },
    }));

    Alpine.data("viewportReveal", () => ({
        visible: userPrefersReducedMotion(),
        reveal() {
            this.visible = true;
        },
    }));

    Alpine.data("socialShare", () => ({
        shareUrl: "",
        shareTitle: "",
        copied: false,
        copyFailed: false,
        init() {
            this.shareUrl = this.$el.dataset.shareUrl || "";
            this.shareTitle = this.$el.dataset.shareTitle || "";
        },
        share(provider) {
            // si un provider est passé, on l'utilise
            if (provider) {
                const urls = {
                    facebook: `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(this.shareUrl)}`,
                    twitter: `https://twitter.com/intent/tweet?url=${encodeURIComponent(this.shareUrl)}&text=${encodeURIComponent(this.shareTitle)}`,
                    linkedin: `https://www.linkedin.com/shareArticle?mini=true&url=${encodeURIComponent(this.shareUrl)}&title=${encodeURIComponent(this.shareTitle)}`,
                    whatsapp: `https://api.whatsapp.com/send?text=${encodeURIComponent(`${this.shareTitle} - ${this.shareUrl}`)}`,
                };
                const url = urls[provider];
                if (url) window.open(url, "_blank", "noopener,noreferrer");
            } else {
                // Fallback : utiliser l'API Web Share si disponible, sinon copier le lien
                if (navigator.share) {
                    navigator
                        .share({
                            title: this.shareTitle,
                            url: this.shareUrl,
                        })
                        .catch(() => {});
                } else {
                    this.copyLink();
                }
            }
        },
        async copyLink() {
            const url = this.shareUrl || window.location.href;

            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(url);
                } else {
                    const input = document.createElement("textarea");
                    input.value = url;
                    input.setAttribute("readonly", "");
                    input.style.position = "fixed";
                    input.style.opacity = "0";
                    document.body.append(input);
                    input.select();

                    const copied = document.execCommand("copy");
                    input.remove();

                    if (!copied) throw new Error("Clipboard copy failed");
                }

                this.copyFailed = false;
                this.copied = true;
            } catch {
                this.copied = false;
                this.copyFailed = true;
            }

            setTimeout(() => {
                this.copied = false;
                this.copyFailed = false;
            }, 3000);
        },
    }));

    Alpine.data("footerCitationReveal", () => ({
        init() {
            this.$nextTick(() => {
                if (userPrefersReducedMotion() || typeof gsap === "undefined") {
                    return;
                }

                const original = this.$refs.originalText;
                const warning = this.$refs.warningText;

                if (!original || !warning) {
                    return;
                }

                gsap.set(warning, { opacity: 0 });

                const tl = gsap.timeline({ paused: true });
                tl.to(
                    original,
                    {
                        y: -20,
                        opacity: 0,
                        duration: 0.3,
                        ease: "power2.in",
                    },
                    0,
                );
                tl.fromTo(
                    warning,
                    { y: 20, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.4,
                        ease: "back.out(1.2)",
                    },
                    "-=0.15",
                );

                this.$el.addEventListener("mouseenter", () => tl.play());
                this.$el.addEventListener("mouseleave", () => tl.reverse());
            });
        },
    }));

    Alpine.data("returnToTopButton", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof SplitText === "undefined"
            ) {
                return;
            }

            const button = this.$el.querySelector("button");
            if (!button) {
                return;
            }

            const textWrapper = button.querySelector("[data-text]");
            const arrow = button.querySelector("svg");
            if (!textWrapper || !arrow) {
                return;
            }

            const split = new SplitText(textWrapper, { type: "chars" });
            const chars = split.chars;
            const tl = gsap.timeline({ paused: true });
            tl.to(chars, {
                keyframes: [
                    { y: -10, opacity: 0, duration: 0.2, ease: "power2.in" },
                    { y: 10, opacity: 0, duration: 0 },
                    { y: 0, opacity: 1, duration: 0.2, ease: "power2.out" },
                ],
                stagger: 0.02,
            });
            tl.to(
                arrow,
                {
                    keyframes: [
                        { y: -30, duration: 0.25, ease: "power2.in" },
                        { y: 30, duration: 0 },
                        { y: 0, duration: 0.25, ease: "power2.out" },
                    ],
                },
                0.1,
            );

            button.addEventListener("mouseenter", () => tl.play());
            button.addEventListener("mouseleave", () => tl.reverse());
        },
        scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: userPrefersReducedMotion() ? "auto" : "smooth",
            });
        },
    }));

    Alpine.data("hoverStatsCard", () => ({
        init() {
            if (userPrefersReducedMotion() || typeof gsap === "undefined") {
                return;
            }

            const card = this.$el;
            const background = this.$refs.background;
            const topLeftCorner = this.$refs.topLeftCorner;
            const bottomLeftCorner = this.$refs.bottomLeftCorner;
            const topRightCorner = this.$refs.topRightCorner;
            const bottomRightCorner = this.$refs.bottomRightCorner;

            if (
                !background ||
                !topLeftCorner ||
                !bottomLeftCorner ||
                !topRightCorner ||
                !bottomRightCorner
            ) {
                return;
            }

            const tl = gsap.timeline({ paused: true });
            tl.fromTo(
                background,
                { scale: 1 },
                { scale: 1.02, duration: 0.25, ease: "power2.out" },
                0,
            );
            tl.to(
                topLeftCorner,
                { x: -5, y: -5, duration: 0.25, ease: "power2.out" },
                0,
            );
            tl.to(
                topRightCorner,
                { x: 5, y: -5, duration: 0.25, ease: "power2.out" },
                0,
            );
            tl.to(
                bottomLeftCorner,
                { x: -5, y: 5, duration: 0.25, ease: "power2.out" },
                0,
            );
            tl.to(
                bottomRightCorner,
                { x: 5, y: 5, duration: 0.25, ease: "power2.out" },
                0,
            );

            card.addEventListener("mouseenter", () => tl.play());
            card.addEventListener("mouseleave", () => tl.reverse());
        },
    }));

    Alpine.data("rotatingBadge", () => ({
        init() {
            if (userPrefersReducedMotion() || typeof gsap === "undefined") {
                return;
            }

            const tweens = [];
            let playing = false;
            const rotatingEl = this.$el.querySelector("[data-rotating]");
            if (!rotatingEl) {
                return;
            }

            const rotate = () => {
                gsap.to(rotatingEl, {
                    rotation: "+=60",
                    duration: 0.5,
                    ease: "sine.out",
                    onComplete: () => {
                        if (playing) {
                            gsap.delayedCall(0.5, rotate);
                        }
                    },
                });
            };

            const boxes = Array.from(this.$el.querySelectorAll("[data-box]"));
            const delays = [0, 0.2, 0.1];
            boxes.forEach((box, i) => {
                tweens.push(
                    gsap.to(box, {
                        opacity: 0.3,
                        repeat: -1,
                        yoyo: true,
                        duration: 0.4,
                        delay: delays[i] || 0,
                        ease: "power1.inOut",
                        paused: true,
                    }),
                );
            });

            const group = this.$el.closest(".group");
            if (!group) {
                return;
            }

            group.addEventListener("mouseenter", () => {
                playing = true;
                tweens.forEach((t) => t.resume());
                rotate();
            });
            group.addEventListener("mouseleave", () => {
                playing = false;
                tweens.forEach((t) => t.pause());
            });
        },
    }));

    Alpine.data("buttonTextReveal", () => ({
        init() {
            if (userPrefersReducedMotion() || typeof gsap === "undefined") return;
            const link = this.$el.querySelector("a");
            if (!link) return;

            const text = link.querySelector("[data-text]");
            const icon = link.querySelector("svg");
            const arrow = link.querySelector("svg:last-child");

            if (!text || !icon || !arrow) return;

            const tl = gsap.timeline({ paused: true });

            // Icône : rotation + zoom
            tl.to(
                icon,
                {
                    rotation: 360,
                    scale: 1.15,
                    duration: 0.35,
                    ease: "power2.out",
                },
                0,
            );

            // Texte : fondu + léger décalage (sans SplitText, espacement préservé)
            tl.fromTo(
                text,
                {
                    opacity: 0,
                    y: 4,
                },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.3,
                    ease: "power2.out",
                },
                0.05,
            );

            // Flèche
            tl.to(
                arrow,
                {
                    x: 3,
                    duration: 0.25,
                    ease: "power2.out",
                },
                0.1,
            );

            link.addEventListener("mouseenter", () => tl.play());
            link.addEventListener("mouseleave", () => {
                tl.reverse();
            });
        },
    }));

    Alpine.data("autoAnimateGrid", () => ({
        init() {
            if (userPrefersReducedMotion()) return;

            if (
                typeof Alpine === "undefined" ||
                typeof Alpine.autoAnimate === "undefined"
            ) {
                return;
            }

            Alpine.autoAnimate(this.$el, {
                duration: 320,
                easing: "cubic-bezier(0.16, 1, 0.3, 1)",
            });

            if (
                typeof window.Livewire !== "undefined" &&
                typeof window.Livewire.hook === "function"
            ) {
                const preserveHeight = () => {
                    try {
                        const height = this.$el.getBoundingClientRect().height;
                        this.$el.style.minHeight = `${height}px`;
                    } catch (e) {
                        console.debug(
                            "autoAnimateGrid: preserve height failed",
                            e,
                        );
                    }
                };

                const releaseHeight = () => {
                    try {
                        this.$el.style.minHeight = "";
                    } catch (e) {
                        console.debug(
                            "autoAnimateGrid: release height failed",
                            e,
                        );
                    }
                };

                try {
                    window.Livewire.hook("message.sent", () => {
                        preserveHeight();
                    });

                    window.Livewire.hook("message.processed", () => {
                        setTimeout(releaseHeight, 280);
                    });
                } catch (e) {
                    console.debug(
                        "autoAnimateGrid: livewire hooks unavailable",
                        e,
                    );
                }
            }
        },
    }));

    // Filament section state as a named Alpine component to avoid inline x-data object literals (CSP parser errors)
    Alpine.data(
        "filamentSection",
        (collapsed = false, persist = false, collapseId = null) => ({
            isCollapsed: collapsed,
            init() {
                // If persistence is requested, use localStorage to remember collapsed state
                if (persist) {
                    try {
                        const key = `section-${collapseId ?? this.$el.id}-isCollapsed`;
                        const stored = localStorage.getItem(key);
                        if (stored !== null) {
                            this.isCollapsed = stored === "true";
                        }
                        this.$watch("isCollapsed", (value) => {
                            localStorage.setItem(key, value ? "true" : "false");
                        });
                    } catch (e) {
                        // localStorage could be blocked by tracking prevention — ignore errors silently
                    }
                }
            },
        }),
    );

    Alpine.data("animatedStat", (rawValue) => ({
        shown: false,
        count: 0,
        targetRaw: rawValue,
        parsedTarget: 0,
        suffix: "",
        init() {
            // Analyser la valeur brute
            const raw = String(this.targetRaw).trim();
            const numericOnly = raw
                .replace(/\s+/g, "")
                .match(/^(\d+(?:[.,]\d+)?)/);
            if (numericOnly) {
                this.parsedTarget = Number(numericOnly[1].replace(",", "."));
                const suffixMatch = raw.match(/^[\d\s,.]+(.*)$/);
                this.suffix = suffixMatch ? suffixMatch[1].trim() : "";
            } else {
                this.suffix = raw;
            }

            // Surveiller 'shown' pour lancer l'animation automatiquement
            this.$watch("shown", (value) => {
                if (value) {
                    this.animate();
                }
            });
        },
        formatValue(value) {
            if (!this.parsedTarget) {
                return this.targetRaw;
            }
            return `${Math.round(value).toLocaleString("fr-FR")}${this.suffix ? " " + this.suffix : ""}`;
        },
        animate() {
            if (!this.parsedTarget || this.count) return;
            if (userPrefersReducedMotion()) {
                this.count = this.parsedTarget;

                return;
            }

            const start = performance.now();
            const duration = 1100;
            const target = this.parsedTarget;
            const tick = (timestamp) => {
                const progress = Math.min((timestamp - start) / duration, 1);
                this.count = target * progress;
                if (progress < 1) {
                    window.requestAnimationFrame(tick);
                } else {
                    this.count = target;
                }
            };
            window.requestAnimationFrame(tick);
        },
    }));

    Alpine.data("passkeyRegistration", (options = {}) => ({
        supported: false,
        showForm: Boolean(options.expanded),
        name: "",
        loading: false,
        error: null,
        init() {
            this.name = this.getDefaultPasskeyName();
            this.updateSupport();
            window.addEventListener(
                "passkeys:ready",
                () => this.updateSupport(),
                { once: true },
            );
        },
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        getDefaultPasskeyName() {
            const ua = navigator.userAgent;
            const browser = [
                { pattern: /Edg|Edge/, name: "Edge" },
                { pattern: /OPR|Opera|OPiOS/, name: "Opera" },
                { pattern: /Firefox|FxiOS/, name: "Firefox" },
                { pattern: /Chrome|CriOS/, name: "Chrome" },
                { pattern: /Safari/, name: "Safari" },
            ].find((item) => item.pattern.test(ua))?.name;
            const os = [
                { pattern: /iPhone/, name: "iPhone" },
                { pattern: /iPad|Macintosh(?=.*Mobile)/, name: "iPad" },
                { pattern: /Android/, name: "Android" },
                { pattern: /Mac/, name: "Mac" },
                { pattern: /Windows/, name: "Windows" },
            ].find((item) => item.pattern.test(ua))?.name;
            return [browser, os].filter(Boolean).join(" on ") || "";
        },
        focusInput() {
            this.$nextTick(() => {
                this.$refs.passkeyNameInput?.focus();
            });
        },
        async register() {
            if (!this.name.trim()) {
                return;
            }
            this.loading = true;
            this.error = null;
            try {
                await window.Passkeys.register({ name: this.name });
                this.name = "";
                this.showForm = false;
                await $wire.loadPasskeys();
            } catch (e) {
                if (e.constructor?.name !== "UserCancelledError") {
                    this.error = e.message;
                }
            } finally {
                this.loading = false;
            }
        },
        cancel() {
            this.showForm = false;
            this.name = "";
            this.error = null;
        },
    }));

    Alpine.data("passkeyVerify", () => ({
        supported: false,
        loading: false,
        error: null,
        optionsRoute: "",
        submitRoute: "",
        init() {
            this.updateSupport();
            this.optionsRoute = this.$el.dataset.optionsRoute || "";
            this.submitRoute = this.$el.dataset.submitRoute || "";
            window.addEventListener(
                "passkeys:ready",
                () => this.updateSupport(),
                { once: true },
            );
        },
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        async verify() {
            this.loading = true;
            this.error = null;
            try {
                const response = await window.Passkeys.verify({
                    routes: {
                        options: this.optionsRoute,
                        submit: this.submitRoute,
                    },
                });
                Livewire.navigate(response.redirect || "/dashboard");
            } catch (e) {
                if (e.constructor?.name !== "UserCancelledError") {
                    this.error = e.message;
                }
            } finally {
                this.loading = false;
            }
        },
    }));

    Alpine.data("focusFirstInput", () => ({
        init() {
            this.$nextTick(function () {
                const input = this.$el.querySelector("input");
                if (input) {
                    input.focus();
                }
            });
        },
    }));

    Alpine.data("twoFactorChallenge", () => ({
        showRecoveryInput: false,
        code: "",
        recovery_code: "",
        init(initialRecovery = false) {
            this.showRecoveryInput = Boolean(initialRecovery);
            if (!this.showRecoveryInput) {
                this.focusOtp();
            }
        },
        focusOtp() {
            this.$nextTick(() => {
                const input = this.$refs.otp?.querySelector("input");
                if (input) {
                    input.focus();
                }
            });
        },
        toggleInput() {
            this.showRecoveryInput = !this.showRecoveryInput;
            this.code = "";
            this.recovery_code = "";

            this.$nextTick(() => {
                if (this.showRecoveryInput) {
                    this.$refs.recovery_code?.focus();
                } else {
                    this.focusOtp();
                }
            });
        },
    }));

    Alpine.data("clipboardCopy", () => ({
        copied: false,
        async copy() {
            try {
                const text = this.$el.dataset.copyText || "";
                await navigator.clipboard.writeText(text);
                this.copied = true;
                setTimeout(() => {
                    this.copied = false;
                }, 1500);
            } catch (e) {
                console.warn("Could not copy to clipboard", e);
            }
        },
    }));

    Alpine.data("cspState", () => ({
        shown: false,
        visible: false,
        open: false,
        hover: false,
        hovered: false,
        lightbox: false,
        active: null,
        activeImage: "",
        showRecoveryCodes: false,
        currentNumberOfDigits: null,
    }));

    Alpine.data("serviceGallery", (items = []) => ({
        items: Array.isArray(items) ? items : [],
        view: "grid",
        activeIndex: 0,
        lightbox: false,
        zoom: 1,
        panX: 0,
        panY: 0,
        isDragging: false,
        dragStartX: 0,
        dragStartY: 0,
        touchStartX: 0,
        touchDeltaX: 0,
        autoplay: false,
        autoplayTimer: null,
        autoplayProgress: 0,
        progressTimer: null,
        imageLoading: false,
        get current() {
            return this.items[this.activeIndex] ?? null;
        },
        get total() {
            return this.items.length;
        },
        get counterLabel() {
            const current = String(this.activeIndex + 1).padStart(2, "0");
            const total = String(this.total).padStart(2, "0");
            return `${current} / ${total}`;
        },
        init() {
            this.preloadNeighbors(0);
        },
        destroy() {
            this.stopAutoplay();
            this.unlockScroll();
        },
        setView(mode) {
            this.view = mode === "spotlight" ? "spotlight" : "grid";
            this.preloadNeighbors(this.activeIndex);
        },
        select(index) {
            if (!this.total) return;
            const nextIndex = (index + this.total) % this.total;
            if (nextIndex !== this.activeIndex) {
                this.imageLoading = true;
            }
            this.activeIndex = nextIndex;
            this.resetZoom();
            this.preloadNeighbors(nextIndex);
            this.scrollThumbIntoView(nextIndex);
            if (this.autoplay) {
                this.restartAutoplayProgress();
            }
        },
        openLightbox(index = this.activeIndex) {
            if (!this.total) return;
            this.activeIndex = (index + this.total) % this.total;
            this.resetZoom();
            this.imageLoading = true;
            this.lightbox = true;
            this.lockScroll();
            this.preloadNeighbors(this.activeIndex);
            this.$nextTick(() => {
                this.scrollThumbIntoView(this.activeIndex);
            });
        },
        closeLightbox() {
            this.lightbox = false;
            this.stopAutoplay();
            this.resetZoom();
            this.unlockScroll();
        },
        next() {
            this.select(this.activeIndex + 1);
        },
        prev() {
            this.select(this.activeIndex - 1);
        },
        onImageLoad() {
            this.imageLoading = false;
        },
        toggleZoom() {
            if (this.zoom > 1) {
                this.resetZoom();
            } else {
                this.zoom = 1.85;
                this.panX = 0;
                this.panY = 0;
            }
        },
        zoomIn() {
            this.zoom = Math.min(3, Number((this.zoom + 0.5).toFixed(2)));
        },
        zoomOut() {
            const next = Math.max(1, Number((this.zoom - 0.5).toFixed(2)));
            this.zoom = next;
            if (next === 1) {
                this.panX = 0;
                this.panY = 0;
            }
        },
        resetZoom() {
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
            this.isDragging = false;
        },
        startDrag(event) {
            if (this.zoom <= 1) return;
            this.isDragging = true;
            this.dragStartX = event.clientX - this.panX;
            this.dragStartY = event.clientY - this.panY;
        },
        onDrag(event) {
            if (!this.isDragging || this.zoom <= 1) return;
            this.panX = event.clientX - this.dragStartX;
            this.panY = event.clientY - this.dragStartY;
        },
        endDrag() {
            this.isDragging = false;
        },
        onTouchStart(event) {
            if (this.zoom > 1 || !event.touches?.length) return;
            this.touchStartX = event.touches[0].clientX;
            this.touchDeltaX = 0;
        },
        onTouchMove(event) {
            if (this.zoom > 1 || !event.touches?.length) return;
            this.touchDeltaX = event.touches[0].clientX - this.touchStartX;
        },
        onTouchEnd() {
            if (this.zoom > 1) return;
            if (Math.abs(this.touchDeltaX) > 48) {
                if (this.touchDeltaX < 0) {
                    this.next();
                } else {
                    this.prev();
                }
            }
            this.touchDeltaX = 0;
        },
        toggleAutoplay() {
            if (this.autoplay) {
                this.stopAutoplay();
            } else {
                this.startAutoplay();
            }
        },
        startAutoplay() {
            if (this.total < 2) return;
            this.autoplay = true;
            this.restartAutoplayProgress();
        },
        restartAutoplayProgress() {
            if (this.autoplayTimer) clearInterval(this.autoplayTimer);
            if (this.progressTimer) clearInterval(this.progressTimer);
            this.autoplayProgress = 0;
            const duration = 4500;
            const step = 50;
            this.progressTimer = setInterval(() => {
                this.autoplayProgress = Math.min(
                    100,
                    this.autoplayProgress + (step / duration) * 100,
                );
            }, step);
            this.autoplayTimer = setInterval(() => {
                this.select(this.activeIndex + 1);
            }, duration);
        },
        stopAutoplay() {
            this.autoplay = false;
            this.autoplayProgress = 0;
            if (this.autoplayTimer) {
                clearInterval(this.autoplayTimer);
                this.autoplayTimer = null;
            }
            if (this.progressTimer) {
                clearInterval(this.progressTimer);
                this.progressTimer = null;
            }
        },
        handleKeydown(event) {
            if (!this.lightbox) return;
            if (event.key === "Escape") {
                this.closeLightbox();
            } else if (event.key === "ArrowRight") {
                event.preventDefault();
                this.next();
            } else if (event.key === "ArrowLeft") {
                event.preventDefault();
                this.prev();
            } else if (event.key === "+" || event.key === "=") {
                event.preventDefault();
                this.zoomIn();
            } else if (event.key === "-") {
                event.preventDefault();
                this.zoomOut();
            } else if (event.key === "0") {
                event.preventDefault();
                this.resetZoom();
            } else if (event.key === " ") {
                event.preventDefault();
                this.toggleAutoplay();
            }
        },
        preloadNeighbors(index) {
            if (this.total < 2) return;
            const candidates = [
                this.items[(index + 1) % this.total],
                this.items[(index - 1 + this.total) % this.total],
            ];
            candidates.forEach((item) => {
                const src = item?.large || item?.url;
                if (src) {
                    const img = new Image();
                    img.src = src;
                }
            });
        },
        scrollThumbIntoView(index) {
            this.$nextTick(() => {
                const selector = `[data-gallery-thumb="${index}"]`;
                const el = document.querySelector(selector);
                el?.scrollIntoView({
                    behavior: "smooth",
                    inline: "center",
                    block: "nearest",
                });
            });
        },
        lockScroll() {
            document.documentElement.classList.add("overflow-hidden");
        },
        unlockScroll() {
            document.documentElement.classList.remove("overflow-hidden");
        },
        get imageTransformStyle() {
            return `transform: translate(${this.panX}px, ${this.panY}px) scale(${this.zoom});`;
        },
    }));

    Alpine.data("teamMemberGrid", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof ScrollTrigger === "undefined"
            ) {
                return;
            }

            const articles = gsap.utils.toArray(
                this.$el.querySelectorAll("article"),
            );

            articles.forEach((article, index) => {
                // Déterminer le nombre de colonnes selon la largeur (sm: 640px = 2 cols, lg: 1024px = 3 cols)
                let cols = 1;
                if (window.innerWidth >= 1024) cols = 3;
                else if (window.innerWidth >= 640) cols = 2;

                // Sur mobile (1 colonne), on limite le délai.
                // Sur grille, on crée un effet de cascade basé sur la ligne et la colonne.
                const row = Math.floor(index / cols);
                const col = index % cols;

                // Délai plus court : 0.05s (au lieu de 0.1s)
                const staggerDelay =
                    cols === 1
                        ? Math.min(index, 3) * 0.05 // Mobile : plafonner le délai après les 3 premières cartes
                        : (row + col) * 0.05;

                gsap.fromTo(
                    article,
                    { opacity: 0, y: 20 },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.4, // Plus rapide (0.4s au lieu de 0.6s)
                        ease: "power2.out",
                        scrollTrigger: {
                            trigger: article,
                            start: "top bottom-=40", // Déclenchement plus tôt (40px au lieu de 80px)
                            toggleActions: "play none none none",
                        },
                        delay: staggerDelay,
                    },
                );
            });
        },
    }));

    Alpine.data("HeroReveal", () => ({
        init() {
            if (userPrefersReducedMotion() || typeof gsap === "undefined") return;

            const refs = this.$refs;
            if (
                !refs.bgImage &&
                !refs.badge &&
                !refs.buttons &&
                !refs.author &&
                !refs.title &&
                !refs.subtitle
            ) {
                return;
            }

            const getAuthorElement = () => {
                if (!refs.author) {
                    return null;
                }

                if (refs.author.querySelector) {
                    return refs.author.querySelector("p") || refs.author;
                }

                return refs.author;
            };

            const runAnimation = () => {
                const tl = gsap.timeline({
                    defaults: { ease: "expo.out", duration: 0.75 },
                });

                if (refs.bgImage) {
                    gsap.set(refs.bgImage, {
                        transformOrigin: "center center",
                        scale: 1.05,
                    });

                    tl.to(
                        refs.bgImage,
                        {
                            scale: 1,
                            duration: 1.2,
                            ease: "power3.out",
                        },
                        0,
                    );
                }

                if (refs.title) {
                    tl.from(
                        refs.title,
                        { y: 26, opacity: 0, duration: 0.5 },
                        0.15,
                    );
                }

                const authorElement = getAuthorElement();
                if (authorElement) {
                    let authorSplit = null;
                    try {
                        if (typeof SplitText !== "undefined") {
                            authorSplit = new SplitText(authorElement, {
                                type: "words",
                            });
                        }
                    } catch (error) {
                        authorSplit = null;
                    }

                    if (authorSplit && authorSplit.words?.length > 0) {
                        tl.from(
                            authorSplit.words,
                            {
                                opacity: 0,
                                y: 12,
                                stagger: 0.02,
                                duration: 0.35,
                                ease: "power2.out",
                            },
                            "-=0.25",
                        );
                    } else {
                        tl.from(
                            refs.author,
                            {
                                opacity: 0,
                                y: 12,
                                duration: 0.35,
                                ease: "power2.out",
                            },
                            "-=0.25",
                        );
                    }
                }

                if (refs.subtitle) {
                    tl.from(
                        refs.subtitle,
                        { y: 20, opacity: 0, duration: 0.45 },
                        "-=0.15",
                    );
                }

                if (refs.buttons) {
                    tl.from(
                        refs.buttons,
                        {
                            opacity: 0,
                            y: 10,
                            duration: 0.35,
                            ease: "power2.out",
                        },
                        "-=0.15",
                    );
                }

                if (refs.decoLine) {
                    tl.from(
                        refs.decoLine,
                        {
                            scaleX: 0,
                            transformOrigin: "left center",
                            opacity: 0,
                            duration: 0.35,
                        },
                        "-=0.25",
                    );
                }
            };

            const image = refs.bgImage;
            if (image instanceof HTMLImageElement && !image.complete) {
                image.addEventListener("load", runAnimation, { once: true });
            } else {
                runAnimation();
            }
        },
    }));

    Alpine.data("heroImageReveal", () => ({
        init() {
            const reducedMotion = window.matchMedia(
                "(prefers-reduced-motion: reduce)",
            ).matches;
            if (
                reducedMotion ||
                typeof gsap === "undefined" ||
                typeof ScrollTrigger === "undefined"
            )
                return;

            const refs = this.$refs;
            if (!refs.takeOff) return;

            gsap.fromTo(
                refs.takeOff,
                { autoAlpha: 0, y: 30 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.7,
                    ease: "circ.out",
                    scrollTrigger: {
                        trigger: this.$el,
                        start: "top bottom-=100px",
                    },
                },
            );
        },
    }));

    Alpine.data("homeHeroReveal", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof SplitText === "undefined" ||
                typeof ScrollTrigger === "undefined"
            )
                return;
            const tl = gsap.timeline({
                defaults: { ease: "expo.out", duration: 0.8 },
                scrollTrigger: {
                    trigger: this.$el,
                    start: "top 80%",
                    once: true,
                },
            });
            if (this.$refs.bgImage) {
                tl.from(
                    this.$refs.bgImage,
                    { scale: 1.05, duration: 1.4, ease: "power3.out" },
                    0,
                );
            }
            const authorElement =
                this.$refs.author?.querySelector?.("p") || this.$refs.author;
            let authorSplit = null;
            if (authorElement) {
                try {
                    if (typeof SplitText !== "undefined") {
                        authorSplit = new SplitText(authorElement, {
                            type: "words",
                        });
                    }
                } catch (error) {
                    authorSplit = null;
                }
            }

            if (this.$refs.badge) {
                tl.from(this.$refs.badge, { y: 40, opacity: 0 }, 0.3);
            }
            if (this.$refs.buttons) {
                tl.from(
                    this.$refs.buttons,
                    { opacity: 0, y: 15, duration: 0.4, ease: "power2.out" },
                    "-=0.15",
                );
            }

            if (authorSplit && authorSplit.words?.length > 0) {
                tl.from(
                    authorSplit.words,
                    {
                        opacity: 0,
                        y: 10,
                        stagger: 0.02,
                        duration: 0.35,
                        ease: "power2.out",
                    },
                    "-=0.25",
                );
            } else if (this.$refs.author) {
                tl.from(
                    this.$refs.author,
                    { opacity: 0, y: 10, duration: 0.35, ease: "power2.out" },
                    "-=0.25",
                );
            }

            if (this.$refs.title) {
                tl.from(this.$refs.title, { y: 50, opacity: 0 }, 0.5);
            }
            if (this.$refs.subtitle) {
                tl.from(this.$refs.subtitle, { y: 30, opacity: 0 }, 0.7);
            }
            // Ligne retirée : .from(this.$refs.cta, ...)
            if (this.$refs.decoLine) {
                tl.from(
                    this.$refs.decoLine,
                    { scaleX: 0, duration: 0.5, ease: "power1.out" },
                    "-=0.1",
                );
            }
        },
    }));

    Alpine.data("aboutHeroReveal", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof SplitText === "undefined" ||
                typeof ScrollTrigger === "undefined"
            )
                return;
            const tl = gsap.timeline({
                defaults: { ease: "expo.out", duration: 0.8 },
                scrollTrigger: {
                    trigger: this.$el,
                    start: "top 80%",
                    once: true,
                },
            });
            if (this.$refs.bgImage) {
                tl.from(
                    this.$refs.bgImage,
                    { scale: 1.05, duration: 1.4, ease: "power3.out" },
                    0,
                );
            }
            const authorElement =
                this.$refs.author?.querySelector?.("p") || this.$refs.author;
            let authorSplit = null;
            if (authorElement) {
                try {
                    if (typeof SplitText !== "undefined") {
                        authorSplit = new SplitText(authorElement, {
                            type: "words",
                        });
                    }
                } catch (error) {
                    authorSplit = null;
                }
            }

            if (this.$refs.badge) {
                tl.from(this.$refs.badge, { y: 40, opacity: 0 }, 0.3);
            }
            if (this.$refs.buttons) {
                tl.from(
                    this.$refs.buttons,
                    { opacity: 0, y: 15, duration: 0.4, ease: "power2.out" },
                    "-=0.15",
                );
            }

            if (authorSplit && authorSplit.words?.length > 0) {
                tl.from(
                    authorSplit.words,
                    {
                        opacity: 0,
                        y: 10,
                        stagger: 0.02,
                        duration: 0.35,
                        ease: "power2.out",
                    },
                    "-=0.25",
                );
            } else if (this.$refs.author) {
                tl.from(
                    this.$refs.author,
                    { opacity: 0, y: 10, duration: 0.35, ease: "power2.out" },
                    "-=0.25",
                );
            }

            if (this.$refs.title) {
                tl.from(this.$refs.title, { y: 50, opacity: 0 }, 0.5);
            }
            if (this.$refs.subtitle) {
                tl.from(this.$refs.subtitle, { y: 30, opacity: 0 }, 0.7);
            }
            // Ligne retirée : .from(this.$refs.cta, ...)
            if (this.$refs.decoLine) {
                tl.from(
                    this.$refs.decoLine,
                    { scaleX: 0, duration: 0.5, ease: "power1.out" },
                    "-=0.1",
                );
            }
        },
    }));

    Alpine.data("aboutQuoteReveal", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof ScrollTrigger === "undefined"
            )
                return;

            const refs = this.$refs;
            // Si aucun élément n'est présent, on ne fait rien
            if (
                !refs.badge &&
                !refs.quote &&
                !refs.author &&
                !refs.subtitle &&
                !refs.buttons &&
                !refs.decoLine &&
                !refs.bgImage
            )
                return;

            const tl = gsap.timeline({
                defaults: { ease: "power2.out" },
                scrollTrigger: {
                    trigger: this.$el,
                    start: "top 80%",
                    once: true,
                },
            });

            if (refs.bgImage)
                tl.from(
                    refs.bgImage,
                    { scale: 1.08, duration: 1.6, ease: "power2.out" },
                    0,
                );
            if (refs.badge)
                tl.from(
                    refs.badge,
                    { opacity: 0, y: 12, duration: 0.35, ease: "power1.out" },
                    0,
                );

            if (refs.quote && typeof SplitText !== "undefined") {
                const quoteSplit = new SplitText(refs.quote, { type: "chars" });
                tl.from(
                    quoteSplit.chars,
                    {
                        opacity: 0,
                        y: 25,
                        rotateX: -10,
                        stagger: 0.012,
                        duration: 0.5,
                        ease: "back.out(1.2)",
                    },
                    "-=0.15",
                );
            }

            if (refs.author && typeof SplitText !== "undefined") {
                const authorSplit = new SplitText(refs.author, {
                    type: "words",
                });
                tl.from(
                    authorSplit.words,
                    {
                        opacity: 0,
                        y: 10,
                        stagger: 0.02,
                        duration: 0.35,
                        ease: "power2.out",
                    },
                    "-=0.25",
                );
            }

            if (refs.subtitle && typeof SplitText !== "undefined") {
                const subtitleSplit = new SplitText(refs.subtitle, {
                    type: "lines",
                });
                tl.from(
                    subtitleSplit.lines,
                    {
                        opacity: 0,
                        y: 12,
                        stagger: 0.04,
                        duration: 0.4,
                        ease: "power2.out",
                    },
                    "-=0.2",
                );
            }

            if (refs.buttons)
                tl.from(
                    refs.buttons,
                    { opacity: 0, y: 15, duration: 0.4, ease: "power2.out" },
                    "-=0.15",
                );
            if (refs.decoLine)
                tl.from(
                    refs.decoLine,
                    { scaleX: 0, duration: 0.5, ease: "power1.out" },
                    "-=0.1",
                );
        },
    }));

    Alpine.data("serviceHeroReveal", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof SplitText === "undefined" ||
                typeof ScrollTrigger === "undefined"
            ) {
                return;
            }

            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: this.$el,
                    start: "top 80%",
                    once: true,
                },
            });

            tl.from(
                this.$refs.bg,
                { scale: 1.05, duration: 1.4, ease: "power3.out" },
                0,
            );

            const title = new SplitText(this.$refs.title, {
                type: "words,chars",
            });
            const excerpt = new SplitText(this.$refs.excerpt, {
                type: "lines",
            });

            tl.from(
                title.chars,
                {
                    opacity: 0,
                    y: 30,
                    rotateX: -15,
                    stagger: 0.015,
                    duration: 0.6,
                    ease: "back.out(1.6)",
                },
                "-=0.4",
            ).from(
                excerpt.lines,
                {
                    opacity: 0,
                    y: 20,
                    stagger: 0.05,
                    duration: 0.5,
                    ease: "power3.out",
                },
                "-=0.5",
            );
        },
    }));

    Alpine.data("projectShowHeroReveal", () => ({
        init() {
            if (
                userPrefersReducedMotion() ||
                typeof gsap === "undefined" ||
                typeof SplitText === "undefined" ||
                typeof ScrollTrigger === "undefined"
            ) {
                return;
            }

            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: this.$el,
                    start: "top 80%",
                    once: true,
                },
            });

            tl.from(
                this.$refs.bg,
                { scale: 1.05, duration: 1.4, ease: "power3.out" },
                0,
            );

            const title = new SplitText(this.$refs.title, {
                type: "words,chars",
            });
            const subtitle = new SplitText(this.$refs.subtitle, {
                type: "words",
            });

            tl.from(
                this.$refs.badges,
                { opacity: 0, y: 20, duration: 0.4, ease: "power2.out" },
                0,
            )
                .from(
                    title.chars,
                    {
                        opacity: 0,
                        y: 60,
                        rotateX: -15,
                        stagger: 0.025,
                        duration: 0.9,
                        ease: "back.out(1.6)",
                    },
                    "-=0.4",
                )
                .from(
                    subtitle.words,
                    {
                        opacity: 0,
                        y: 20,
                        stagger: 0.04,
                        duration: 0.6,
                        ease: "power3.out",
                    },
                    "-=0.5",
                )
                .from(
                    this.$refs.meta,
                    { opacity: 0, y: 30, duration: 0.6, ease: "power3.out" },
                    "-=0.3",
                );
        },
    }));

    const calendarEventCaches = new WeakMap();
    const calendarEventCacheFor = (component) => {
        let cache = calendarEventCaches.get(component);

        if (!cache) {
            cache = {
                eventsSource: null,
                activeType: null,
                searchQuery: null,
                filteredEvents: [],
                dateEventsSource: null,
                dateEvents: new Map(),
            };
            calendarEventCaches.set(component, cache);
        }

        return cache;
    };

    Alpine.data("googleAgendaBoard", () => ({
        events: [],
        view: "month",
        weekStartsOn: 1,
        dayStartHour: 8,
        dayEndHour: 20,
        activeType: "all",
        searchQuery: "",
        showWeekends: true,
        cursorIso: "",
        miniCursorIso: "",
        selectedIso: "",
        selectedEvent: null,
        categoryStyles: {
            mentorat: { label: "Mentorat", iconClass: "text-violet-700 dark:text-violet-300" },
            atelier: { label: "Atelier", iconClass: "text-amber-700 dark:text-amber-300" },
            visioconference: { label: "Visio", iconClass: "text-sky-700 dark:text-sky-300" },
            presentation: { label: "Présentation", iconClass: "text-rose-700 dark:text-rose-300" },
            formation: { label: "Formation", iconClass: "text-emerald-700 dark:text-emerald-300" },
        },

        init() {
            const raw = this.$el?.dataset?.calendarConfig;
            if (raw) {
                try {
                    const cfg = JSON.parse(raw);
                    this.events = Array.isArray(cfg.events) ? cfg.events : [];
                    this.view = cfg.initialView === "agenda" ? "planning" : (cfg.initialView || "month");
                    this.weekStartsOn = Number(cfg.weekStartsOn ?? 1);
                    this.dayStartHour = Number(cfg.dayStartHour ?? 8);
                    this.dayEndHour = Number(cfg.dayEndHour ?? 20);
                    this.showWeekends = cfg.showWeekends !== false;
                } catch {}
            }

            const today = this.toIso(new Date());
            this.cursorIso = today;
            this.miniCursorIso = today;
            this.selectedIso = today;
        },

        toIso(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, "0");
            const d = String(date.getDate()).padStart(2, "0");
            return `${y}-${m}-${d}`;
        },

        fromIso(iso) {
            const parts = String(iso || "").split("-").map(Number);
            if (parts.length !== 3 || parts.some(Number.isNaN)) {
                return new Date();
            }
            return new Date(parts[0], parts[1] - 1, parts[2]);
        },

        goToday() {
            const today = this.toIso(new Date());
            this.cursorIso = today;
            this.miniCursorIso = today;
            this.selectedIso = today;
            this.selectedEvent = null;
        },

        navigate(delta) {
            const d = this.fromIso(this.cursorIso);
            if (this.view === "day") {
                d.setDate(d.getDate() + delta);
            } else if (this.view === "fourDay") {
                d.setDate(d.getDate() + delta * 4);
            } else if (this.view === "week") {
                d.setDate(d.getDate() + delta * 7);
            } else if (this.view === "year") {
                d.setFullYear(d.getFullYear() + delta);
            } else {
                d.setMonth(d.getMonth() + delta);
            }
            this.cursorIso = this.toIso(d);
            this.miniCursorIso = this.cursorIso;
            this.selectedIso = this.cursorIso;
            this.selectedEvent = null;
        },

        syncVisibleDate(iso) {
            const selectedDate = this.fromIso(iso);
            const cursorDate = this.fromIso(this.cursorIso);
            const changesVisiblePeriod = this.view === "day"
                || this.view === "fourDay"
                || this.view === "week";
            const changesVisibleMonth = selectedDate.getFullYear() !== cursorDate.getFullYear()
                || selectedDate.getMonth() !== cursorDate.getMonth();

            if (changesVisiblePeriod || (this.view === "month" && changesVisibleMonth)) {
                this.cursorIso = iso;
            }

            const miniDate = this.fromIso(this.miniCursorIso || this.cursorIso);
            if (selectedDate.getFullYear() !== miniDate.getFullYear()
                || selectedDate.getMonth() !== miniDate.getMonth()) {
                this.miniCursorIso = iso;
            }
        },

        selectDate(iso) {
            this.selectedIso = iso;
            this.syncVisibleDate(iso);
            this.selectedEvent = null;
        },

        openEvent(ev) {
            this.selectedEvent = ev;
            if (ev?.dateIso) {
                this.selectedIso = ev.dateIso;
                this.syncVisibleDate(ev.dateIso);
            }
        },

        setView(view) {
            this.view = view;
            this.selectedEvent = null;
        },

        selectMonth(iso) {
            const date = this.fromIso(iso);
            date.setDate(1);
            this.cursorIso = this.toIso(date);
            this.miniCursorIso = this.cursorIso;
            this.selectedIso = this.cursorIso;
            this.view = "month";
        },

        navigateMiniMonth(delta) {
            const date = this.fromIso(this.miniCursorIso || this.cursorIso);
            date.setDate(1);
            date.setMonth(date.getMonth() + delta);
            this.miniCursorIso = this.toIso(date);
        },

        get filteredEvents() {
            const query = this.searchQuery.trim().toLocaleLowerCase("fr-FR");
            const cache = calendarEventCacheFor(this);

            if (cache.eventsSource === this.events
                && cache.activeType === this.activeType
                && cache.searchQuery === query) {
                return cache.filteredEvents;
            }

            cache.eventsSource = this.events;
            cache.activeType = this.activeType;
            cache.searchQuery = query;
            cache.filteredEvents = this.events
                .filter((event) => this.activeType === "all" || event.type === this.activeType)
                .filter((event) => {
                    if (!query) return true;
                    return [event.title, event.description, event.formation, event.location, event.typeLabel]
                        .filter(Boolean)
                        .some((value) => String(value).toLocaleLowerCase("fr-FR").includes(query));
                })
                .sort((a, b) => String(a.dateIso).localeCompare(String(b.dateIso)) || String(a.time).localeCompare(String(b.time)));

            cache.dateEventsSource = null;

            return cache.filteredEvents;
        },

        get categories() {
            const types = new Map();
            for (const event of this.events) {
                if (!event.type || types.has(event.type)) continue;
                const style = this.categoryStyles[event.type] || {};
                types.set(event.type, {
                    key: event.type,
                    label: style.label || event.typeLabel || "Événement",
                    iconClass: style.iconClass || "text-emerald-700 dark:text-emerald-300",
                });
            }
            return [...types.values()];
        },

        get visibleEvents() {
            return this.filteredEvents;
        },

        eventsForDate(iso) {
            const filteredEvents = this.filteredEvents;
            const cache = calendarEventCacheFor(this);

            if (cache.dateEventsSource !== filteredEvents) {
                cache.dateEvents = new Map();

                for (const event of filteredEvents) {
                    const dateEvents = cache.dateEvents.get(event.dateIso) || [];
                    dateEvents.push(event);
                    cache.dateEvents.set(event.dateIso, dateEvents);
                }

                cache.dateEventsSource = filteredEvents;
            }

            return cache.dateEvents.get(iso) || [];
        },

        eventsForDateAndHour(iso, hour) {
            return this.eventsForDate(iso).filter(
                (event) => Number(event.hour) === Number(hour),
            );
        },

        get periodTitle() {
            const d = this.fromIso(this.cursorIso);
            if (this.view === "day") {
                return new Intl.DateTimeFormat("fr-FR", {
                    day: "numeric",
                    month: "long",
                    year: "numeric",
                }).format(d);
            }
            if (this.view === "year") return String(d.getFullYear());
            if (this.view === "fourDay") {
                const end = new Date(d);
                end.setDate(end.getDate() + 3);
                const format = new Intl.DateTimeFormat("fr-FR", { day: "numeric", month: "short" });
                return `${format.format(d)} – ${format.format(end)} ${end.getFullYear()}`;
            }
            if (this.view === "week") {
                const first = this.visibleWeekDays[0];
                const last = this.visibleWeekDays[this.visibleWeekDays.length - 1];
                if (first && last) {
                    const start = this.fromIso(first.iso);
                    const end = this.fromIso(last.iso);
                    const sameMonth = start.getMonth() === end.getMonth();
                    const startLabel = new Intl.DateTimeFormat("fr-FR", {
                        day: "numeric",
                        ...(sameMonth ? {} : { month: "short" }),
                    }).format(start);
                    const endLabel = new Intl.DateTimeFormat("fr-FR", {
                        day: "numeric",
                        month: "short",
                        year: "numeric",
                    }).format(end);
                    return `${startLabel} – ${endLabel}`;
                }
            }
            return new Intl.DateTimeFormat("fr-FR", {
                month: "long",
                year: "numeric",
            }).format(d);
        },

        get miniMonthTitle() {
            return new Intl.DateTimeFormat("fr-FR", {
                month: "long",
                year: "numeric",
            }).format(this.fromIso(this.miniCursorIso || this.cursorIso));
        },

        get selectedDateFormatted() {
            const d = this.fromIso(this.selectedIso);
            return new Intl.DateTimeFormat("fr-FR", {
                weekday: "long",
                day: "numeric",
                month: "long",
            }).format(d);
        },

        get weekdayHeaders() {
            return this.weekStartsOn === 0
                ? ["Dim", "Lun", "Mar", "Mer", "Jeu", "Ven", "Sam"]
                : ["Lun", "Mar", "Mer", "Jeu", "Ven", "Sam", "Dim"];
        },

        get hourSlots() {
            const hours = [];
            for (let h = this.dayStartHour; h <= this.dayEndHour; h++) {
                hours.push(h);
            }
            return hours;
        },

        get weekDays() {
            const base = this.fromIso(this.cursorIso);
            const day = base.getDay();
            const diff =
                this.weekStartsOn === 0
                    ? -day
                    : day === 0
                      ? -6
                      : 1 - day;
            const start = new Date(base);
            start.setDate(base.getDate() + diff);
            const todayIso = this.toIso(new Date());
            const days = [];
            for (let i = 0; i < 7; i++) {
                const cur = new Date(start);
                cur.setDate(start.getDate() + i);
                const iso = this.toIso(cur);
                days.push({
                    iso,
                    day: cur.getDate(),
                    shortName: new Intl.DateTimeFormat("fr-FR", {
                        weekday: "short",
                    }).format(cur),
                    isToday: iso === todayIso,
                });
            }
            return days;
        },

        get visibleWeekDays() {
            const weekDays = this.weekDays;
            if (this.view === "day") {
                return weekDays.filter((day) => day.iso === this.cursorIso);
            }
            let days = weekDays;
            if (!this.showWeekends) days = days.filter((day) => {
                const weekday = this.fromIso(day.iso).getDay();
                return weekday !== 0 && weekday !== 6;
            });
            if (this.view === "fourDay") {
                const start = this.fromIso(this.cursorIso);
                return Array.from({ length: 4 }, (_, index) => {
                    const date = new Date(start);
                    date.setDate(start.getDate() + index);
                    const iso = this.toIso(date);
                    return {
                        iso,
                        day: date.getDate(),
                        shortName: new Intl.DateTimeFormat("fr-FR", { weekday: "short" }).format(date),
                        isToday: iso === this.toIso(new Date()),
                    };
                }).filter((day) => {
                    if (this.showWeekends) return true;
                    const weekday = this.fromIso(day.iso).getDay();
                    return weekday !== 0 && weekday !== 6;
                });
            }
            return days;
        },

        get miniMonthCells() {
            const current = this.fromIso(this.miniCursorIso || this.cursorIso);
            const firstOfMonth = new Date(current.getFullYear(), current.getMonth(), 1);
            const startDay = firstOfMonth.getDay();
            const offset = this.weekStartsOn === 0 ? startDay : (startDay === 0 ? 6 : startDay - 1);
            const gridStart = new Date(current.getFullYear(), current.getMonth(), 1 - offset);
            const count = 42;
            const todayIso = this.toIso(new Date());
            return Array.from({ length: count }, (_, index) => {
                const date = new Date(gridStart);
                date.setDate(gridStart.getDate() + index);
                const iso = this.toIso(date);
                return {
                    iso,
                    day: date.getDate(),
                    inMonth: date.getMonth() === current.getMonth(),
                    isToday: iso === todayIso,
                };
            });
        },

        get yearMonths() {
            const year = this.fromIso(this.cursorIso).getFullYear();
            return Array.from({ length: 12 }, (_, index) => {
                const month = new Date(year, index, 1);
                const iso = this.toIso(month);
                return {
                    iso,
                    label: new Intl.DateTimeFormat("fr-FR", { month: "long" }).format(month),
                    count: this.filteredEvents.filter((event) => String(event.dateIso).startsWith(iso.slice(0, 7))).length,
                };
            });
        },

        get monthCells() {
            const current = this.fromIso(this.cursorIso);
            const year = current.getFullYear();
            const month = current.getMonth();
            const firstOfMonth = new Date(year, month, 1);
            const startDay = firstOfMonth.getDay();
            const offset =
                this.weekStartsOn === 0
                    ? startDay
                    : startDay === 0
                      ? 6
                      : startDay - 1;
            const gridStart = new Date(year, month, 1 - offset);
            const todayIso = this.toIso(new Date());
            const cells = [];

            for (let i = 0; i < 42; i++) {
                const cellDate = new Date(gridStart);
                cellDate.setDate(gridStart.getDate() + i);
                const iso = this.toIso(cellDate);
                cells.push({
                    iso,
                    day: cellDate.getDate(),
                    inMonth: cellDate.getMonth() === month,
                    isToday: iso === todayIso,
                });
            }
            return cells;
        },
    }));
});

// ---------- Cookie Consent (Alpine data global) ----------
const registerCookieConsentAlpineData = () => {
    const register = () => {
        Alpine.data("cookieConsent", () => ({
            show: false,
            preferences: false,

            init() {
                const getWireId = () => {
                    let element = this.$el;
                    while (element) {
                        if (
                            element.hasAttribute &&
                            element.hasAttribute("wire:id")
                        ) {
                            return element.getAttribute("wire:id");
                        }
                        element = element.parentElement;
                    }
                    return null;
                };

                const bindEntangle = () => {
                    const wireId = getWireId();
                    const component = wireId
                        ? window.Livewire?.find(wireId)
                        : null;
                    if (!component) {
                        document.addEventListener(
                            "livewire:load",
                            bindEntangle,
                            { once: true },
                        );
                        return;
                    }
                    this.show = component.entangle("showBanner");
                    this.preferences = component.entangle("showPreferences");
                };
                bindEntangle();

                if (
                    this.show &&
                    !userPrefersReducedMotion() &&
                    typeof window.gsap !== "undefined"
                ) {
                    const banner = this.$refs.banner;
                    if (banner) {
                        window.gsap.set(banner, { yPercent: 120, opacity: 0 });
                        setTimeout(() => {
                            window.gsap.to(banner, {
                                yPercent: 0,
                                opacity: 1,
                                duration: 0.7,
                                ease: "power4.out",
                                clearProps: "transform",
                            });
                        }, 400);
                    }
                }

                this.$watch("show", (value) => {
                    if (
                        !value &&
                        this.$refs.banner &&
                        !userPrefersReducedMotion() &&
                        typeof window.gsap !== "undefined"
                    ) {
                        window.gsap.to(this.$refs.banner, {
                            yPercent: 120,
                            opacity: 0,
                            duration: 0.5,
                            ease: "power3.in",
                        });
                    }
                });
 
                this.$watch("preferences", (value) => {
                    if (
                        userPrefersReducedMotion() ||
                        typeof window.gsap === "undefined"
                    ) {
                        return;
                    }
                    const modal = this.$refs.modal;
                    const backdrop = this.$refs.backdrop;
 
                    if (value) {
                        if (modal) {
                            window.gsap.fromTo(
                                modal,
                                { y: 40, opacity: 0, scale: 0.96 },
                                {
                                    y: 0,
                                    opacity: 1,
                                    scale: 1,
                                    duration: 0.5,
                                    ease: "back.out(1.1)",
                                },
                            );
                        }
                        if (backdrop) {
                            window.gsap.fromTo(
                                backdrop,
                                { opacity: 0 },
                                { opacity: 1, duration: 0.4 },
                            );
                        }
                    } else {
                        if (modal) {
                            window.gsap.to(modal, {
                                y: 20,
                                opacity: 0,
                                scale: 0.96,
                                duration: 0.25,
                                ease: "power2.in",
                            });
                        }
                        if (backdrop) {
                            window.gsap.to(backdrop, {
                                opacity: 0,
                                duration: 0.25,
                            });
                        }
                    }
                });
            },
        }));
    };

    if (window.Alpine) {
        register();
    }
    document.addEventListener("alpine:init", register, { once: true });
};

registerCookieConsentAlpineData();

// ---------- Scoped Hero Animations (opt-in only, no global card hijacking) ----------
const initGlobalAnimations = () => {
    if (document.querySelector("[data-no-global-animations]")) return;

    if (userPrefersReducedMotion()) {
        return;
    }

    if (
        typeof window.gsap === "undefined" ||
        typeof window.ScrollTrigger === "undefined"
    ) {
        return;
    }

    const heroBlocks = window.gsap.utils
        .toArray(".gsap-hero-reveal")
        .filter((block) => !block.dataset.gsapAnimated && !block.closest(".no-animate"));

    if (!heroBlocks.length) {
        return;
    }

    heroBlocks.forEach((block) => {
        block.dataset.gsapAnimated = "true";
    });

    safeGsapFromTo(
        heroBlocks,
        { opacity: 0, y: 14 },
        {
            opacity: 1,
            y: 0,
            duration: 0.45,
            stagger: 0.06,
            ease: "power2.out",
            overwrite: true,
        },
    );
};

document.addEventListener("click", (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const anchor = event.target.closest('a[href^="#"]:not([href="#"])');
    const href = anchor?.getAttribute("href");

    if (!anchor || !href) {
        return;
    }

    const target = document.querySelector(href);

    if (!target) {
        return;
    }

    event.preventDefault();
    target.scrollIntoView({
        behavior: userPrefersReducedMotion() ? "auto" : "smooth",
    });
});

document.addEventListener("livewire:navigated", () => {
    if (!pageHasGsapFeatures() || !canRunGsap()) {
        return;
    }

    loadGsap()
        .then(() => setTimeout(initGlobalAnimations, 50))
        .catch((error) => {
            console.error("GauDev: impossible de charger les animations de cette page.", error);
        });
});

document.addEventListener("DOMContentLoaded", () => {
    if (!pageHasGsapFeatures() || !canRunGsap()) {
        return;
    }

    loadGsap()
        .then(initGlobalAnimations)
        .catch((error) => {
            console.error("GauDev: impossible de charger les animations de cette page.", error);
        });
});

// @livewireScriptConfig fournit la configuration sans démarrer le script CDN.
// Flux a déjà enregistré ses extensions avant l'exécution de ce module.

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';

Promise.all([chartFeaturesReady, gsapFeaturesReady])
    .catch((error) => {
        console.error("GauDev: impossible de charger une fonctionnalité de cette page.", error);
    })
    .finally(() => Livewire.start());
