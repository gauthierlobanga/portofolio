const testimonialCarouselStates = new WeakMap();

export const registerTestimonialsCarousel = (Alpine, loadGsap) => {
    Alpine.data("testimonialsCarousel", (items = [], labels = {}) => ({
        items,
        labels,
        index: 0,
        paused: false,
        hovered: false,
        hasFocus: false,
        reducedMotion: false,
        autoplayDuration: 8000,
        progressKey: 0,
        timer: null,
        statusMessage: "",

        get current() {
            return this.items[this.index];
        },

        get isAutoplayRunning() {
            return (
                this.items.length >= 2
                && !this.paused
                && !this.hovered
                && !this.hasFocus
                && !this.reducedMotion
                && !document.hidden
            );
        },

        get formattedIndex() {
            return String(this.index + 1).padStart(2, "0");
        },

        get formattedTotal() {
            return String(this.items.length).padStart(2, "0");
        },

        async init() {
            const state = {
                gsap: null,
                motionQuery: window.matchMedia("(prefers-reduced-motion: reduce)"),
                motionChangeHandler: null,
                visibilityChangeHandler: null,
                entryAnimation: null,
                swapAnimation: null,
            };
            testimonialCarouselStates.set(this.$root, state);
            this.reducedMotion = state.motionQuery.matches;
            state.motionChangeHandler = (event) => {
                this.reducedMotion = event.matches;

                if (this.reducedMotion) {
                    this.clearAutoplay();
                    state.entryAnimation?.kill();
                    state.swapAnimation?.kill();
                    state.gsap?.set(
                        this.$root.querySelectorAll("[data-testimonial-entry], [data-testimonial-quote], [data-testimonial-type], [data-testimonial-name], [data-testimonial-role]"),
                        { clearProps: "opacity,visibility,transform,filter" },
                    );
                } else {
                    this.scheduleAutoplay();
                }
            };
            state.motionQuery.addEventListener("change", state.motionChangeHandler);

            state.visibilityChangeHandler = () => {
                if (document.hidden) {
                    this.clearAutoplay();
                } else {
                    this.scheduleAutoplay();
                }
            };
            document.addEventListener("visibilitychange", state.visibilityChangeHandler);

            try {
                state.gsap = await loadGsap();
            } catch (error) {
                console.error("GauDev: impossible de charger l’animation des témoignages.", error);
            }

            if (!this.$root.isConnected) return;

            this.$nextTick(() => {
                if (!this.reducedMotion) {
                    this.animateEntry();
                }

                this.scheduleAutoplay();
            });
        },

        roleAndCompany() {
            return [this.current.role, this.current.company].filter(Boolean).join(" · ");
        },

        ratingLabel() {
            if (this.current.rating === null) {
                return "";
            }

            const rating = Number.isInteger(this.current.rating)
                ? this.current.rating
                : this.current.rating.toLocaleString("fr-FR", { maximumFractionDigits: 1 });

            return `★ ${rating}/5`;
        },

        select(index, announce = false) {
            if (!this.items[index] || index === this.index) {
                return;
            }

            const apply = () => {
                this.index = index;
                this.progressKey += 1;
                this.statusMessage = announce
                    ? `${this.labels.selected} : ${this.current.name}`
                    : "";
                this.scheduleAutoplay();
            };

            if (this.reducedMotion) {
                apply();
                return;
            }

            const state = testimonialCarouselStates.get(this.$root);

            if (!state?.gsap) {
                apply();
                return;
            }

            const targets = this.$root.querySelectorAll("[data-testimonial-animated]");

            state.swapAnimation?.kill();
            state.swapAnimation = state.gsap.to(targets, {
                autoAlpha: 0,
                y: -8,
                duration: 0.16,
                ease: "power2.in",
                onComplete: () => {
                    apply();
                    this.$nextTick(() => {
                        state.swapAnimation = state.gsap.fromTo(
                            targets,
                            { autoAlpha: 0, y: 12 },
                            {
                                autoAlpha: 1,
                                y: 0,
                                duration: 0.34,
                                stagger: 0.03,
                                ease: "power3.out",
                                clearProps: "opacity,visibility,transform",
                            },
                        );
                    });
                },
            });
        },

        next(announce = false) {
            if (this.items.length < 2) {
                return;
            }

            this.select((this.index + 1) % this.items.length, announce);
        },

        prev(announce = false) {
            if (this.items.length < 2) {
                return;
            }

            this.select((this.index - 1 + this.items.length) % this.items.length, announce);
        },

        togglePause() {
            this.paused = !this.paused;

            if (this.paused) {
                this.clearAutoplay();
            } else {
                this.progressKey += 1;
                this.scheduleAutoplay();
            }
        },

        handleFocusOut(event) {
            if (this.$root.contains(event.relatedTarget)) {
                return;
            }

            this.hasFocus = false;
            this.scheduleAutoplay();
        },

        clearAutoplay() {
            if (this.timer !== null) {
                window.clearTimeout(this.timer);
                this.timer = null;
            }
        },

        scheduleAutoplay() {
            this.clearAutoplay();

            if (!this.isAutoplayRunning) {
                return;
            }

            this.timer = window.setTimeout(() => {
                this.timer = null;
                this.next();
            }, this.autoplayDuration);
        },

        animateEntry() {
            const state = testimonialCarouselStates.get(this.$root);
            const entries = Array.from(this.$root.querySelectorAll("[data-testimonial-entry]"));

            if (entries.length > 0 && state?.gsap) {
                state.entryAnimation = state.gsap.fromTo(
                    entries,
                    { autoAlpha: 0, y: 24 },
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.65,
                        stagger: 0.08,
                        ease: "power3.out",
                        clearProps: "opacity,visibility,transform",
                    },
                );
            }
        },

        destroy() {
            this.clearAutoplay();
            const state = testimonialCarouselStates.get(this.$root);

            if (!state) return;

            state.motionQuery.removeEventListener("change", state.motionChangeHandler);
            document.removeEventListener("visibilitychange", state.visibilityChangeHandler);
            state.entryAnimation?.kill();
            state.swapAnimation?.kill();
            testimonialCarouselStates.delete(this.$root);
        },
    }));
};
