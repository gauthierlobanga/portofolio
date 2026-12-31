document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    Alpine.data("announcementBanner", (dismissKey, startsAt = null, endsAt = null, copy = {}) => ({
        visible: true,
        expanded: window.matchMedia("(min-width: 640px)").matches,
        state: "upcoming",
        label: copy.starts ?? "Débute dans",
        remaining: "",
        interval: null,
        copy: {
            starts: copy.starts ?? "Débute dans",
            ends: copy.ends ?? "Se termine dans",
            ongoing: copy.ongoing ?? "Événement en cours",
            unavailable: copy.unavailable ?? "Date à confirmer",
        },

        init() {
            try {
                this.visible = window.localStorage.getItem(dismissKey) !== "dismissed";
                const savedExpansion = window.localStorage.getItem(`${dismissKey}-expanded`);

                if (savedExpansion !== null) {
                    this.expanded = savedExpansion !== "false";
                }
            } catch {
                this.visible = true;
            }

            this.$nextTick(() => {
                if (document.documentElement.dataset.collapsedAnnouncement === dismissKey) {
                    delete document.documentElement.dataset.collapsedAnnouncement;
                }
            });

            if (!this.visible) {
                return;
            }

            if (!startsAt) {
                this.state = "unavailable";
                this.label = this.copy.unavailable;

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

        toggleExpanded() {
            this.expanded = !this.expanded;

            try {
                window.localStorage.setItem(`${dismissKey}-expanded`, String(this.expanded));
            } catch {}
        },

        update() {
            const startTimestamp = Date.parse(startsAt);
            const endTimestamp = endsAt ? Date.parse(endsAt) : null;

            if (!Number.isFinite(startTimestamp)) {
                this.state = "unavailable";
                this.label = this.copy.unavailable;

                if (this.interval !== null) {
                    window.clearInterval(this.interval);
                    this.interval = null;
                }

                return;
            }

            const now = Date.now();

            if (now < startTimestamp) {
                this.state = "upcoming";
                this.label = this.copy.starts;
                this.remaining = this.formatRemaining(startTimestamp - now);

                return;
            }

            if (!Number.isFinite(endTimestamp)) {
                this.state = "ongoing";
                this.label = this.copy.ongoing;
                this.remaining = "";

                if (this.interval !== null) {
                    window.clearInterval(this.interval);
                    this.interval = null;
                }

                return;

            }

            if (now < endTimestamp) {
                this.state = "ongoing";
                this.label = this.copy.ends;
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
