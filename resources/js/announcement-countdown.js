document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    Alpine.data("announcementBanner", (dismissKey, startsAt = null, endsAt = null) => ({
        visible: true,
        state: "upcoming",
        label: "Débute dans",
        remaining: "",
        interval: null,

        init() {
            try {
                this.visible = window.localStorage.getItem(dismissKey) !== "dismissed";
            } catch {
                this.visible = true;
            }

            if (!this.visible || !startsAt) {
                return;
            }

            this.update();
            this.interval = window.setInterval(() => this.update(), 1000);
        },

        dismiss() {
            this.visible = false;

            try {
                window.localStorage.setItem(dismissKey, "dismissed");
            } catch {}

            if (this.interval !== null) {
                window.clearInterval(this.interval);
                this.interval = null;
            }
        },

        update() {
            const startTimestamp = Date.parse(startsAt);
            const endTimestamp = endsAt ? Date.parse(endsAt) : null;

            if (!Number.isFinite(startTimestamp)) {
                this.state = "unavailable";

                return;
            }

            const now = Date.now();

            if (now < startTimestamp) {
                this.state = "upcoming";
                this.label = "Débute dans";
                this.remaining = this.formatRemaining(startTimestamp - now);

                return;
            }

            if (!Number.isFinite(endTimestamp)) {
                this.state = "ongoing";
                this.label = "Événement en cours";
                this.remaining = "";

                if (this.interval !== null) {
                    window.clearInterval(this.interval);
                    this.interval = null;
                }

                return;

            }

            if (now < endTimestamp) {
                this.state = "ongoing";
                this.label = "Se termine dans";
                this.remaining = this.formatRemaining(endTimestamp - now);

                return;
            }

            this.state = "expired";
            this.remaining = "";
            if (this.interval !== null) {
                window.clearInterval(this.interval);
                this.interval = null;
            }
        },

        formatRemaining(milliseconds) {
            const totalSeconds = Math.max(0, Math.floor(milliseconds / 1000));
            const days = Math.floor(totalSeconds / 86400);
            const hours = Math.floor((totalSeconds % 86400) / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;
            const clock = `${String(hours).padStart(2, "0")} h ${String(minutes).padStart(2, "0")} min ${String(seconds).padStart(2, "0")} s`;

            return days > 0 ? `${days} j ${clock}` : clock;
        },

        destroy() {
            if (this.interval !== null) {
                window.clearInterval(this.interval);
            }
        },
    }));
});
