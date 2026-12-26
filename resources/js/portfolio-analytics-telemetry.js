const routeName = document.querySelector('meta[name="portfolio-analytics-route"]')?.content ?? "";
const endpoint = document.querySelector('meta[name="portfolio-analytics-endpoint"]')?.content ?? "";
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? "";
const consentMeta = document.querySelector('meta[name="google-analytics-consent"]');
const seoScope = document.querySelector('meta[name="portfolio-analytics-seo-scope"]')?.content === "public"
    ? "public"
    : "private";
const excludedRoute = /^(filament\.|pulse\.)/i.test(routeName);

if (routeName && endpoint && csrfToken && !excludedRoute) {
    let hasConsent = consentMeta?.content === "granted";
    let hasSent = false;
    let latestLcp = null;
    let clsSessionValue = 0;
    let clsMaximum = 0;
    let clsSessionStart = 0;
    let clsLastShift = 0;
    let maxInteractionDuration = 0;
    let sendTimer = null;

    const observe = (type, onEntries, buffered = true) => {
        if (!("PerformanceObserver" in window)) {
            return;
        }

        try {
            const observer = new PerformanceObserver((list) => onEntries(list.getEntries()));
            observer.observe({ type, buffered });
        } catch {
            // Some browsers do not support every entry type.
        }
    };

    const seoSignals = () => {
        const hasTitle = document.title.trim().length > 0;
        const hasDescription = Boolean(document.querySelector('meta[name="description"]')?.content.trim());
        const hasCanonical = Boolean(document.querySelector('link[rel="canonical"]')?.href);
        const hasHeading = document.querySelectorAll("h1").length === 1;
        const hasOpenGraph = Boolean(document.querySelector('meta[property="og:title"]')?.content.trim());
        const isIndexable = !/noindex/i.test(document.querySelector('meta[name="robots"]')?.content ?? "");

        return {
            seo_score: [hasTitle, hasDescription, hasCanonical, hasHeading, hasOpenGraph, isIndexable]
                .filter(Boolean).length,
            seo_title: Number(hasTitle),
            seo_description: Number(hasDescription),
            seo_canonical: Number(hasCanonical),
            seo_h1: Number(hasHeading),
            seo_open_graph: Number(hasOpenGraph),
            seo_indexable: Number(isIndexable),
        };
    };

    const collectMetrics = () => {
        const navigation = performance.getEntriesByType("navigation")[0];
        const firstContentfulPaint = performance.getEntriesByName("first-contentful-paint")[0];
        const loadMs = navigation?.loadEventEnd > 0
            ? navigation.loadEventEnd - navigation.startTime
            : null;

        return {
            route_name: routeName,
            load_ms: loadMs !== null ? Math.round(Math.max(0, loadMs)) : null,
            fcp_ms: firstContentfulPaint ? Math.round(Math.max(0, firstContentfulPaint.startTime)) : null,
            lcp_ms: latestLcp ? Math.round(Math.max(0, latestLcp.startTime)) : null,
            interaction_ms: maxInteractionDuration > 0 ? Math.round(maxInteractionDuration) : null,
            cls_milli: Math.round(Math.max(0, clsMaximum) * 1000),
            seo_scope: seoScope,
            ...seoSignals(),
        };
    };

    const send = async () => {
        if (!hasConsent || hasSent || document.visibilityState === "prerender") {
            return;
        }

        hasSent = true;

        try {
            sessionStorage.setItem(`portfolio-performance:${routeName}:${location.pathname}`, "1");
        } catch {
            // Storage may be unavailable; the in-memory guard still prevents duplicate sends.
        }

        try {
            await fetch(endpoint, {
                method: "POST",
                credentials: "same-origin",
                keepalive: true,
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify(collectMetrics()),
            });
        } catch {
            hasSent = false;
        }
    };

    const scheduleSend = () => {
        if (!hasConsent || hasSent || sendTimer !== null) {
            return;
        }

        sendTimer = window.setTimeout(() => {
            sendTimer = null;
            void send();
        }, 8000);
    };

    observe("largest-contentful-paint", (entries) => {
        latestLcp = entries.at(-1) ?? latestLcp;
    });
    observe("layout-shift", (entries) => {
        entries.forEach((entry) => {
            if (entry.hadRecentInput) {
                return;
            }

            if (entry.startTime - clsLastShift > 1000 || entry.startTime - clsSessionStart > 5000) {
                clsSessionStart = entry.startTime;
                clsSessionValue = 0;
            }

            clsSessionValue += entry.value;
            clsMaximum = Math.max(clsMaximum, clsSessionValue);
            clsLastShift = entry.startTime;
        });
    });
    observe("event", (entries) => {
        entries.forEach((entry) => {
            if (entry.interactionId > 0) {
                maxInteractionDuration = Math.max(maxInteractionDuration, entry.duration);
            }
        });
    });

    try {
        hasSent = sessionStorage.getItem(`portfolio-performance:${routeName}:${location.pathname}`) === "1";
    } catch {
        hasSent = false;
    }

    if (hasConsent) {
        scheduleSend();
    }

    window.addEventListener("cookie-consent-updated", (event) => {
        hasConsent = event.detail?.consents?.analytics === true;

        if (hasConsent) {
            scheduleSend();

            return;
        }

        if (sendTimer !== null) {
            window.clearTimeout(sendTimer);
            sendTimer = null;
        }
    });

    window.addEventListener("pagehide", () => {
        if (sendTimer !== null) {
            window.clearTimeout(sendTimer);
            sendTimer = null;
        }

        void send();
    }, { once: true });
}
