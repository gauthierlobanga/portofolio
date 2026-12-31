const heroSvgMediaQueries = new WeakMap();

export const registerHeroSvgMotion = (Alpine, loadGsap) => {
    Alpine.data("heroSvgMotion", () => ({
        async init() {
            const root = this.$el;
            const svg = root.querySelector("[data-hero-svg]");

            if (!svg) return;

            let gsap;

            try {
                gsap = await loadGsap();
            } catch (error) {
                console.error("GauDev: impossible de charger l’animation SVG.", error);

                return;
            }

            if (!root.isConnected || !gsap?.matchMedia) return;

            const core = svg.querySelector("[data-hero-core]");
            const floaters = [...svg.querySelectorAll("[data-hero-float]")];
            const nodes = [...svg.querySelectorAll("[data-hero-node]")];
            const orbits = [...svg.querySelectorAll("[data-hero-orbit]")];
            const traces = [...svg.querySelectorAll("[data-hero-trace]")];
            const disableContinuousMotion = root.closest(".home-experience") !== null;

            const mediaQuery = gsap.matchMedia();
            heroSvgMediaQueries.set(root, mediaQuery);
            mediaQuery.add(
                {
                    motionAllowed: "(prefers-reduced-motion: no-preference)",
                },
                ({ conditions }) => {
                    if (!conditions.motionAllowed) return;

                    if (core) {
                        gsap.fromTo(
                            core,
                            { y: 12, scale: 0.985, opacity: 0.82 },
                            {
                                y: 0,
                                scale: 1,
                                opacity: 1,
                                duration: 0.95,
                                ease: "power3.out",
                            },
                        );

                        if (!disableContinuousMotion) {
                            gsap.to(core, {
                                y: -4,
                                duration: 5.2,
                                delay: 1,
                                ease: "sine.inOut",
                                repeat: -1,
                                yoyo: true,
                            });
                        }
                    }

                    if (floaters.length) {
                        gsap.fromTo(
                            floaters,
                            { y: 10, scale: 0.92, opacity: 0.55 },
                            {
                                y: 0,
                                scale: 1,
                                opacity: 1,
                                duration: 0.72,
                                delay: 0.18,
                                stagger: 0.12,
                                ease: "back.out(1.35)",
                            },
                        );

                        if (!disableContinuousMotion) {
                            floaters.forEach((floater, index) => {
                                gsap.to(floater, {
                                    y: index % 2 === 0 ? -7 : 6,
                                    duration: 3.8 + index * 0.35,
                                    delay: 1 + index * 0.18,
                                    ease: "sine.inOut",
                                    repeat: -1,
                                    yoyo: true,
                                });
                            });
                        }
                    }

                    if (nodes.length) {
                        gsap.fromTo(
                            nodes,
                            { scale: 0.68, opacity: 0.48 },
                            {
                                scale: 1,
                                opacity: 1,
                                duration: 0.56,
                                delay: 0.32,
                                stagger: 0.09,
                                ease: "back.out(2)",
                            },
                        );

                        if (!disableContinuousMotion) {
                            nodes.forEach((node, index) => {
                                gsap.to(node, {
                                    scale: 1.16,
                                    opacity: 0.76,
                                    transformOrigin: "50% 50%",
                                    duration: 1.45 + (index % 3) * 0.2,
                                    delay: 1.2 + index * 0.16,
                                    ease: "sine.inOut",
                                    repeat: -1,
                                    yoyo: true,
                                });
                            });
                        }
                    }

                    orbits.forEach((orbit, index) => {
                        gsap.to(orbit, {
                            rotation: index % 2 === 0 ? 360 : -360,
                            transformOrigin: "50% 50%",
                            duration: 100 + index * 30,
                            ease: "none",
                            repeat: -1,
                        });
                    });

                    traces.forEach((trace, index) => {
                        let pathLength;

                        try {
                            pathLength = trace.getTotalLength();
                        } catch {
                            return;
                        }

                        if (!Number.isFinite(pathLength) || pathLength <= 0) return;

                        gsap.set(trace, {
                            strokeDasharray: `${pathLength} ${pathLength}`,
                            strokeDashoffset: pathLength,
                        });
                        gsap.to(trace, {
                            strokeDashoffset: 0,
                            duration: 1.1,
                            delay: 0.25 + index * 0.16,
                            ease: "power2.out",
                        });
                    });

                },
            );
        },

        destroy() {
            const mediaQuery = heroSvgMediaQueries.get(this.$el);

            if (!mediaQuery) {
                return;
            }

            mediaQuery.revert();
            heroSvgMediaQueries.delete(this.$el);
        },
    }));
};
