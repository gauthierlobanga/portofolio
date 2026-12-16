const CONSENT_DEFAULTS = {
    analytics_storage: "denied",
    ad_storage: "denied",
    ad_user_data: "denied",
    ad_personalization: "denied",
};

const measurementId = document
    .querySelector('meta[name="google-analytics-measurement-id"]')
    ?.getAttribute("content")
    ?.trim();

if (measurementId && /^G-[A-Z0-9]+$/i.test(measurementId)) {
    const consentMeta = document.querySelector('meta[name="google-analytics-consent"]');
    let analyticsLoaded = false;
    let initialPageViewSent = false;
    let pendingNavigation = null;
    let suspendedForPrivatePage = false;

    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () {
        window.dataLayer.push(arguments);
    };

    window.gtag("consent", "default", CONSENT_DEFAULTS);

    const hasAnalyticsConsent = () => consentMeta?.content === "granted";

    const isPrivatePath = (pathname) => {
        const normalizedPath = pathname.toLowerCase().replace(/\/+$/, "") || "/";
        const privatePrefixes = [
            "/admin",
            "/assessments",
            "/auth",
            "/campus",
            "/communaute",
            "/dashboard",
            "/events",
            "/factures",
            "/login",
            "/messages",
            "/notifications",
            "/payments",
            "/profile",
            "/register",
            "/settings",
            "/trainer",
            "/apprenants",
            "/certificats",
            "/verification",
        ];

        if (privatePrefixes.some((prefix) => normalizedPath === prefix || normalizedPath.startsWith(`${prefix}/`))) {
            return true;
        }

        return /^\/formations\/[^/]+\/(apprendre|inscription)(\/|$)/.test(normalizedPath);
    };

    const publicPage = (pathname = window.location.pathname) => {
        const privatePage = isPrivatePath(pathname);

        return {
            isPrivate: privatePage,
            pageLocation: privatePage
                ? `${window.location.origin}/`
                : `${window.location.origin}${pathname}`,
            pageTitle: privatePage ? "Espace privé" : document.title,
        };
    };

    const setPageContext = (page) => {
        window.gtag("set", {
            page_location: page.pageLocation,
            page_title: page.pageTitle,
            page_referrer: window.location.origin,
        });
    };

    const sendPageView = (page) => {
        setPageContext(page);
        window.gtag("event", "page_view", {
            page_location: page.pageLocation,
            page_title: page.pageTitle,
            page_referrer: window.location.origin,
        });
        initialPageViewSent = true;
    };

    const clearAnalyticsCookies = () => {
        const cookieNames = document.cookie
            .split(";")
            .map((cookie) => cookie.trim().split("=")[0])
            .filter((name) => name === "_ga" || name.startsWith("_ga_"));

        for (const cookieName of cookieNames) {
            document.cookie = `${cookieName}=; Max-Age=0; path=/; SameSite=Lax`;
        }
    };

    const enableAnalytics = () => {
        if (!hasAnalyticsConsent()) {
            return;
        }

        const page = publicPage();

        if (page.isPrivate) {
            window[`ga-disable-${measurementId}`] = true;
            suspendedForPrivatePage = true;

            return;
        }

        window[`ga-disable-${measurementId}`] = false;
        window.gtag("consent", "update", {
            ...CONSENT_DEFAULTS,
            analytics_storage: "granted",
        });

        if (!analyticsLoaded) {
            window.gtag("js", new Date());
            window.gtag("config", measurementId, {
                send_page_view: false,
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
                cookie_domain: "none",
                cookie_expires: 30 * 24 * 60 * 60,
                page_location: page.pageLocation,
                page_title: page.pageTitle,
                page_referrer: window.location.origin,
            });

            const script = document.createElement("script");
            script.async = true;
            script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
            script.dataset.googleAnalytics = measurementId;
            document.head.append(script);
            analyticsLoaded = true;
        }

        if (!initialPageViewSent) {
            sendPageView(page);
        }
    };

    const disableAnalytics = () => {
        window[`ga-disable-${measurementId}`] = true;
        window.gtag("consent", "update", CONSENT_DEFAULTS);
        clearAnalyticsCookies();
        initialPageViewSent = false;
    };

    const suspendAnalyticsForPrivateNavigation = () => {
        if (!analyticsLoaded) {
            suspendedForPrivatePage = true;

            return;
        }

        window[`ga-disable-${measurementId}`] = true;
        window.gtag("consent", "update", CONSENT_DEFAULTS);
        setPageContext(publicPage("/dashboard"));
        suspendedForPrivatePage = true;
    };

    if (hasAnalyticsConsent()) {
        enableAnalytics();
    } else {
        window[`ga-disable-${measurementId}`] = true;
    }

    window.addEventListener("cookie-consent-updated", (event) => {
        const isGranted = event.detail?.consents?.analytics === true;

        if (consentMeta) {
            consentMeta.content = isGranted ? "granted" : "denied";
        }

        if (isGranted) {
            enableAnalytics();
        } else {
            disableAnalytics();
        }
    });

    document.addEventListener("livewire:navigate", (event) => {
        const destination = event.detail?.url instanceof URL
            ? event.detail.url
            : new URL(String(event.detail?.url ?? window.location.href), window.location.href);
        const page = publicPage(destination.pathname);

        pendingNavigation = page;

        if (page.isPrivate) {
            suspendAnalyticsForPrivateNavigation();
        } else if (analyticsLoaded && !suspendedForPrivatePage) {
            setPageContext(page);
        }
    }, true);

    document.addEventListener("livewire:navigated", () => {
        const page = publicPage();
        const navigation = pendingNavigation;
        pendingNavigation = null;

        if (page.isPrivate) {
            suspendAnalyticsForPrivateNavigation();

            return;
        }

        if (!hasAnalyticsConsent()) {
            return;
        }

        const shouldTrackNavigation = navigation !== null && analyticsLoaded;
        enableAnalytics();

        if (shouldTrackNavigation && navigation && !navigation.isPrivate) {
            sendPageView(page);
        }

        suspendedForPrivatePage = false;
    });
}
