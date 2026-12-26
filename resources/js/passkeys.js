import { Passkeys } from '@laravel/passkeys';

window.Passkeys = Passkeys;

const getDefaultPasskeyName = () => {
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
};

const registerPasskeyComponents = () => {
    if (!window.Alpine || window.__gaudevPasskeyComponentsRegistered) {
        return;
    }

    window.__gaudevPasskeyComponentsRegistered = true;

    window.Alpine.data("passkeyRegistration", (options = {}) => ({
        supported: false,
        showForm: Boolean(options.expanded),
        name: "",
        loading: false,
        error: null,
        init() {
            this.name = getDefaultPasskeyName();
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
                await this.$wire.loadPasskeys();
            } catch (error) {
                this.error = error.constructor?.name === "UserCancelledError"
                    ? "La demande a été annulée. Votre compte reste accessible sans passkey."
                    : error.message;
                if (this.$el.dataset.onboarding === "true") {
                    await this.$wire.registrationFailed();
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

    window.Alpine.data("passkeyVerify", () => ({
        supported: false,
        loading: false,
        error: null,
        optionsRoute: "",
        submitRoute: "",
        autofillEnabled: false,
        autofillStarted: false,
        init() {
            this.updateSupport();
            this.optionsRoute = this.$el.dataset.optionsRoute || "";
            this.submitRoute = this.$el.dataset.submitRoute || "";
            this.autofillEnabled = this.$el.dataset.autofill === "true";

            if (this.autofillEnabled) {
                window.requestAnimationFrame(() => this.autofill());
            }

            window.addEventListener(
                "passkeys:ready",
                () => this.updateSupport(),
                { once: true },
            );
        },
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        async autofill() {
            if (!this.supported || !this.autofillEnabled || this.autofillStarted) {
                return;
            }

            this.autofillStarted = true;

            try {
                const response = await window.Passkeys.autofill({
                    routes: {
                        options: this.optionsRoute,
                        submit: this.submitRoute,
                    },
                });

                if (response) {
                    this.navigate(response);
                }
            } catch (error) {
                if (!this.isCancellation(error)) {
                    this.error = this.$el.dataset.errorMessage || "";
                }
            }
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

                this.navigate(response);
            } catch (error) {
                if (!this.isCancellation(error)) {
                    this.error = this.$el.dataset.errorMessage || "";
                }
            } finally {
                this.loading = false;
            }
        },
        isCancellation(error) {
            return ["UserCancelledError", "AbortError", "NotAllowedError"].includes(error?.name);
        },
        navigate(response) {
            const destination = response.redirect || "/dashboard";

            if (window.Livewire?.navigate) {
                window.Livewire.navigate(destination);

                return;
            }

            window.location.assign(destination);
        },
    }));
};

if (window.Alpine) {
    registerPasskeyComponents();
}

document.addEventListener("alpine:init", registerPasskeyComponents, {
    once: true,
});

window.dispatchEvent(new CustomEvent("passkeys:ready"));
