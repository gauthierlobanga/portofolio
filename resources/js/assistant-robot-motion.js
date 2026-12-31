const clamp = (value, minimum, maximum) => Math.min(maximum, Math.max(minimum, value));
const assistantRobotMotions = new WeakMap();

export const registerAssistantRobotMotion = (Alpine, loadGsap) => {
    Alpine.data("assistantRobotMotion", () => ({
        async init() {
            const root = this.$el;
            const robots = [...root.querySelectorAll("[data-assistant-robot]")];

            if (!robots.length) return;

            let gsap;

            try {
                gsap = await loadGsap();
            } catch (error) {
                console.error("GauDev: impossible de charger l’animation de l’assistant.", error);

                return;
            }

            if (!gsap || !root.isConnected) return;

            const motion = {
                animationContext: null,
                pointerMoveHandler: null,
                pointerLeaveHandler: null,
                robotTargets: [],
            };
            assistantRobotMotions.set(root, motion);

            const prefersReducedMotion = window.matchMedia(
                "(prefers-reduced-motion: reduce)",
            ).matches;

            motion.animationContext = gsap.context(() => {
                motion.robotTargets = robots
                    .map((robot, index) => {
                        const head = robot.querySelector("[data-robot-head]");
                        const pupils = [
                            ...robot.querySelectorAll("[data-robot-pupil]"),
                        ];

                        if (!head) return null;

                        gsap.set(head, {
                            transformOrigin: "50% 50%",
                            transformPerspective: 420,
                        });

                        if (!prefersReducedMotion && robot.hasAttribute("data-robot-idle")) {
                            gsap.to(head, {
                                y: -2,
                                duration: 2.6,
                                delay: index * 0.08,
                                ease: "sine.inOut",
                                repeat: -1,
                                yoyo: true,
                            });

                            const antenna = robot.querySelector(
                                "[data-robot-antenna]",
                            );

                            if (antenna) {
                                gsap.to(antenna, {
                                    rotation: 7,
                                    duration: 1.9,
                                    ease: "sine.inOut",
                                    repeat: -1,
                                    yoyo: true,
                                    transformOrigin: "50% 100%",
                                });
                            }
                        }

                        return {
                            robot,
                            rotateX: gsap.quickTo(head, "rotationX", {
                                duration: 0.4,
                                ease: "power3.out",
                            }),
                            rotateY: gsap.quickTo(head, "rotationY", {
                                duration: 0.4,
                                ease: "power3.out",
                            }),
                            pupils: pupils.map((pupil) => ({
                                x: gsap.quickTo(pupil, "x", {
                                    duration: 0.24,
                                    ease: "power3.out",
                                }),
                                y: gsap.quickTo(pupil, "y", {
                                    duration: 0.24,
                                    ease: "power3.out",
                                }),
                            })),
                        };
                    })
                    .filter(Boolean);

                const aura = root.querySelector("[data-robot-aura]");

                if (aura && !prefersReducedMotion) {
                    gsap.to(aura, {
                        scale: 1.12,
                        opacity: 0.78,
                        duration: 2.4,
                        ease: "sine.inOut",
                        repeat: -1,
                        yoyo: true,
                    });
                }
            }, root);

            if (prefersReducedMotion) return;

            motion.pointerMoveHandler = (event) => {
                if (event.pointerType === "touch") return;

                const bounds = root.getBoundingClientRect();

                if (bounds.width === 0 || bounds.height === 0) return;

                for (const target of motion.robotTargets) {
                    const robotBounds = target.robot.getBoundingClientRect();
                    const scale = Math.min(1.2, Math.max(0.24, robotBounds.width / 80));
                    const horizontalReach = Math.max(120, bounds.width * 0.35);
                    const verticalReach = Math.max(100, bounds.height * 0.3);
                    const robotDirectionX = clamp(
                        (event.clientX - (robotBounds.left + robotBounds.width / 2)) /
                            horizontalReach,
                        -1,
                        1,
                    );
                    const robotDirectionY = clamp(
                        (event.clientY - (robotBounds.top + robotBounds.height / 2)) /
                            verticalReach,
                        -1,
                        1,
                    );

                    target.rotateX(-robotDirectionY * 6 * scale);
                    target.rotateY(robotDirectionX * 8 * scale);

                    for (const pupil of target.pupils) {
                        pupil.x(robotDirectionX * 3.4 * scale);
                        pupil.y(robotDirectionY * 2.6 * scale);
                    }
                }
            };

            motion.pointerLeaveHandler = () => {
                for (const target of motion.robotTargets) {
                    target.rotateX(0);
                    target.rotateY(0);

                    for (const pupil of target.pupils) {
                        pupil.x(0);
                        pupil.y(0);
                    }
                }
            };

            root.addEventListener("pointermove", motion.pointerMoveHandler, {
                passive: true,
            });
            root.addEventListener("pointerleave", motion.pointerLeaveHandler, {
                passive: true,
            });
        },

        destroy() {
            const motion = assistantRobotMotions.get(this.$el);

            if (!motion) {
                return;
            }

            if (motion.pointerMoveHandler) {
                this.$el.removeEventListener("pointermove", motion.pointerMoveHandler);
            }

            if (motion.pointerLeaveHandler) {
                this.$el.removeEventListener("pointerleave", motion.pointerLeaveHandler);
            }

            motion.animationContext?.revert();
            assistantRobotMotions.delete(this.$el);
        },
    }));
};
