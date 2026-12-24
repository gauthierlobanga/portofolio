let chartModulePromise;

function loadChartModule() {
    chartModulePromise ??= import("chart.js/auto").catch((error) => {
        chartModulePromise = null;
        throw error;
    });

    return chartModulePromise;
}

document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    Alpine.data("learningDashboardCharts", (data) => ({
        charts: [],
        chartObservers: [],
        renderToken: 0,
        shouldAnimateCharts: false,

        init() {
            this.shouldAnimateCharts = !window.matchMedia("(prefers-reduced-motion: reduce)").matches;

            this.$nextTick(() => this.renderCharts(data));
        },

        async renderCharts(chartData) {
            this.destroyCharts();
            const token = ++this.renderToken;

            await new Promise((resolve) => window.requestAnimationFrame(resolve));

            if (token !== this.renderToken || !this.$el.isConnected) {
                return;
            }

            const isDark = document.documentElement.classList.contains("dark");
            const textColor = isDark ? "#8aa39c" : "#587068";
            const gridColor = isDark ? "rgba(138, 163, 156, 0.16)" : "rgba(88, 112, 104, 0.14)";

            const registerChart = (canvas, configuration) => {
                if (!(canvas instanceof HTMLCanvasElement) || !canvas.isConnected) {
                    return;
                }

                const mountChart = async (retry = 0) => {
                    if (token !== this.renderToken || !canvas.isConnected) {
                        return;
                    }

                    let Chart;

                    try {
                        ({ default: Chart } = await loadChartModule());
                    } catch {
                        if (retry < 2 && token === this.renderToken && canvas.isConnected) {
                            window.setTimeout(() => mountChart(retry + 1), 350 * (retry + 1));
                        }

                        return;
                    }

                    await new Promise((resolve) => window.requestAnimationFrame(resolve));

                    if (token !== this.renderToken || !canvas.isConnected) {
                        return;
                    }

                    Chart.getChart(canvas)?.destroy();

                    this.charts.push(new Chart(canvas, configuration));
                };

                if ("IntersectionObserver" in window) {
                    const observer = new IntersectionObserver((entries) => {
                        if (!entries.some((entry) => entry.isIntersecting)) {
                            return;
                        }

                        observer.disconnect();
                        mountChart();
                    }, { rootMargin: "180px 0px", threshold: 0.01 });

                    this.chartObservers.push(observer);
                    observer.observe(canvas);
                    return;
                }

                mountChart();
            };

            const sharedOptions = {
                responsive: true,
                maintainAspectRatio: false,
                animation: this.shouldAnimateCharts
                    ? { duration: 900, easing: "easeOutQuart" }
                    : false,
                color: textColor,
                plugins: {
                    legend: { labels: { color: textColor, usePointStyle: true, boxWidth: 8, padding: 18 } },
                    tooltip: { backgroundColor: isDark ? "#0c1815" : "#0b1a16", padding: 12, cornerRadius: 10 },
                },
            };

            if (this.$refs.activityChart) {
                registerChart(this.$refs.activityChart, {
                    type: "line",
                    data: {
                        labels: chartData.activity.labels,
                        datasets: [{
                            label: "Modules consultés",
                            data: chartData.activity.values,
                            borderColor: "#10b981",
                            backgroundColor: "rgba(16, 185, 129, 0.14)",
                            fill: true,
                            tension: 0.38,
                            borderWidth: 3,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: textColor }, grid: { color: gridColor } },
                        },
                    },
                });
            }

            if (this.$refs.moduleChart) {
                registerChart(this.$refs.moduleChart, {
                    type: "doughnut",
                    data: {
                        labels: ["Terminés", "En cours", "À démarrer"],
                        datasets: [{
                            data: chartData.modules.values,
                            backgroundColor: ["#10b981", "#f59e0b", isDark ? "#475569" : "#94a3b8"],
                            borderWidth: 0,
                            hoverOffset: 4,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        cutout: "72%",
                        plugins: { ...sharedOptions.plugins, legend: { ...sharedOptions.plugins.legend, position: "bottom" } },
                    },
                });
            }

            if (this.$refs.assessmentChart) {
                const assessmentPalette = ["#10b981", "#3b82f6", "#8b5cf6", "#f59e0b", "#06b6d4"];
                registerChart(this.$refs.assessmentChart, {
                    type: "bar",
                    data: {
                        labels: chartData.assessments.labels,
                        datasets: [{
                            label: "Score moyen (%)",
                            data: chartData.assessments.values,
                            backgroundColor: (chartData.assessments.labels || []).map((_, index) => assessmentPalette[index % assessmentPalette.length]),
                            borderRadius: 8,
                            maxBarThickness: 56,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, max: 100, ticks: { color: textColor, callback: (value) => `${value}%` }, grid: { display: false } },
                        },
                    },
                });
            }

            if (this.$refs.courseChart) {
                registerChart(this.$refs.courseChart, {
                    type: "bar",
                    data: {
                        labels: chartData.courses.labels,
                        datasets: [{
                            label: "Progression",
                            data: chartData.courses.values,
                            backgroundColor: "rgba(16, 185, 129, 0.78)",
                            borderRadius: 8,
                            maxBarThickness: 28,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        indexAxis: "y",
                        scales: {
                            x: { beginAtZero: true, max: 100, ticks: { color: textColor, callback: (value) => `${value}%` }, grid: { color: gridColor } },
                            y: { grid: { display: false }, ticks: { color: textColor } },
                        },
                        plugins: {
                            ...sharedOptions.plugins,
                            legend: { display: false },
                            tooltip: { ...sharedOptions.plugins.tooltip, callbacks: { label: (context) => `${context.raw}% terminé` } },
                        },
                    },
                });
            }

            window.requestAnimationFrame(() => {
                if (token === this.renderToken) {
                    this.charts.forEach((chart) => chart.resize());
                }
            });
        },

        destroy() {
            this.renderToken++;
            this.destroyCharts();
        },

        destroyCharts() {
            this.chartObservers.forEach((observer) => observer.disconnect());
            this.chartObservers = [];
            this.charts.forEach((chart) => chart.destroy());
            this.charts = [];
        },
    }));
});

const learnerDashboardChartSelector = "[data-learning-dashboard-charts]";
let learnerDashboardMorphHookRegistered = false;
let learnerDashboardChartClass = null;
let learnerDashboardDomObserver = null;
const learnerDashboardSectionRenderTokens = new WeakMap();

function attachLearnerDashboardMorphHook() {
    const livewire = window.Livewire;

    if (learnerDashboardMorphHookRegistered || typeof livewire?.hook !== "function") {
        return;
    }

    learnerDashboardMorphHookRegistered = true;
    livewire.hook("morphed", ({ el }) => renderLearnerDashboardCharts(el));
}

function renderLearnerDashboardCharts(root = document, retry = 0) {
    const sections = [];
    const trainerSections = [];

    if (root instanceof Element && root.matches(learnerDashboardChartSelector)) {
        sections.push(root);
    }
    if (root instanceof Element && root.matches("[data-trainer-dashboard-charts]")) {
        trainerSections.push(root);
    }

    if (typeof root.querySelectorAll === "function") {
        sections.push(...root.querySelectorAll(learnerDashboardChartSelector));
        trainerSections.push(...root.querySelectorAll("[data-trainer-dashboard-charts]"));
    }

    const renderTargets = [...new Set([...sections, ...trainerSections])];

    if (renderTargets.length === 0) {
        return;
    }

    const renderTokens = new Map();
    renderTargets.forEach((section) => {
        const token = (learnerDashboardSectionRenderTokens.get(section) ?? 0) + 1;
        learnerDashboardSectionRenderTokens.set(section, token);
        renderTokens.set(section, token);
    });

    window.requestAnimationFrame(async () => {
        let Chart;

        try {
            ({ default: Chart } = await loadChartModule());
        } catch (error) {
            console.error("Impossible de charger les graphiques du tableau de bord.", error);

            if (retry < 2) {
                window.setTimeout(() => renderLearnerDashboardCharts(document, retry + 1), 350 * (retry + 1));
            }

            return;
        }

        await new Promise((resolve) => window.requestAnimationFrame(resolve));

        learnerDashboardChartClass = Chart;

        const isDark = document.documentElement.classList.contains("dark");
        const shouldAnimateChartData = !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        const textColor = isDark ? "#8aa39c" : "#587068";
        const gridColor = isDark ? "rgba(138, 163, 156, 0.16)" : "rgba(88, 112, 104, 0.14)";
        const sharedOptions = {
            responsive: true,
            maintainAspectRatio: false,
            animation: shouldAnimateChartData
                ? { duration: 900, easing: "easeOutQuart" }
                : false,
            color: textColor,
            plugins: {
                legend: { labels: { color: textColor, usePointStyle: true, boxWidth: 8, padding: 18 } },
                tooltip: { backgroundColor: isDark ? "#0c1815" : "#0b1a16", padding: 12, cornerRadius: 10 },
            },
        };

        sections.forEach((section) => {
            if (!section.isConnected || learnerDashboardSectionRenderTokens.get(section) !== renderTokens.get(section)) {
                return;
            }

            let chartData;

            try {
                chartData = JSON.parse(section.dataset.chartData || "{}");
            } catch (error) {
                console.error("Les données des graphiques du tableau de bord sont invalides.", error);
                return;
            }

            const configs = {
                activity: {
                    type: "line",
                    data: {
                        labels: chartData.activity?.labels ?? [],
                        datasets: [{
                            label: "Modules consultés",
                            data: chartData.activity?.values ?? [],
                            borderColor: "#10b981",
                            backgroundColor: "rgba(16, 185, 129, 0.14)",
                            fill: true,
                            tension: 0.38,
                            borderWidth: 3,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: textColor }, grid: { color: gridColor } },
                        },
                    },
                },
                modules: {
                    type: "doughnut",
                    data: {
                        labels: ["Terminés", "En cours", "À démarrer"],
                        datasets: [{
                            data: chartData.modules?.values ?? [],
                            backgroundColor: ["#10b981", "#f59e0b", isDark ? "#475569" : "#94a3b8"],
                            borderWidth: 0,
                            hoverOffset: 4,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        cutout: "72%",
                        plugins: { ...sharedOptions.plugins, legend: { ...sharedOptions.plugins.legend, position: "bottom" } },
                    },
                },
                assessments: {
                    type: "bar",
                    data: {
                        labels: chartData.assessments?.labels ?? [],
                        datasets: [{
                            label: "Score moyen (%)",
                            data: chartData.assessments?.values ?? [],
                            backgroundColor: (chartData.assessments?.labels ?? []).map((_, index) => ["#10b981", "#3b82f6", "#8b5cf6", "#f59e0b", "#06b6d4"][index % 5]),
                            borderRadius: 8,
                            maxBarThickness: 56,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, max: 100, ticks: { color: textColor, callback: (value) => `${value}%` }, grid: { display: false } },
                        },
                    },
                },
                courses: {
                    type: "bar",
                    data: {
                        labels: chartData.courses?.labels ?? [],
                        datasets: [{
                            label: "Progression",
                            data: chartData.courses?.values ?? [],
                            backgroundColor: "rgba(16, 185, 129, 0.78)",
                            borderRadius: 8,
                            maxBarThickness: 28,
                        }],
                    },
                    options: {
                        ...sharedOptions,
                        indexAxis: "y",
                        scales: {
                            x: { beginAtZero: true, max: 100, ticks: { color: textColor, callback: (value) => `${value}%` }, grid: { color: gridColor } },
                            y: { grid: { display: false }, ticks: { color: textColor } },
                        },
                        plugins: {
                            ...sharedOptions.plugins,
                            legend: { display: false },
                            tooltip: { ...sharedOptions.plugins.tooltip, callbacks: { label: (context) => `${context.raw}% terminé` } },
                        },
                    },
                },
            };

            Object.entries(configs).forEach(([chartName, config]) => {
                const canvas = section.querySelector(`[data-dashboard-chart="${chartName}"]`);

                if (!(canvas instanceof HTMLCanvasElement) || !canvas.isConnected) {
                    return;
                }

                const chart = Chart.getChart(canvas);

                if (chart) {
                    chart.data = config.data;
                    chart.options = config.options;
                    chart.update(shouldAnimateChartData ? "default" : "none");
                } else {
                    new Chart(canvas, config);
                }

                window.requestAnimationFrame(() => {
                    if (canvas.isConnected) {
                        Chart.getChart(canvas)?.resize();
                    }
                });
            });
        });

        trainerSections.forEach((section) => {
            if (!section.isConnected || learnerDashboardSectionRenderTokens.get(section) !== renderTokens.get(section)) {
                return;
            }

            let trainerData;
            try {
                trainerData = JSON.parse(section.dataset.chartData || "{}");
            } catch {
                return;
            }

            const trainerConfigs = {
                registrationsByFormation: {
                    type: "bar",
                    data: {
                        labels: trainerData.registrationsByFormation?.labels ?? [],
                        datasets: [
                            {
                                label: "Approuvées",
                                data: trainerData.registrationsByFormation?.approved ?? [],
                                backgroundColor: "#10b981",
                                borderRadius: 6,
                                maxBarThickness: 28,
                            },
                            {
                                label: "En attente",
                                data: trainerData.registrationsByFormation?.pending ?? [],
                                backgroundColor: "#f59e0b",
                                borderRadius: 6,
                                maxBarThickness: 28,
                            },
                        ],
                    },
                    options: {
                        ...sharedOptions,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: textColor }, grid: { color: gridColor } },
                        },
                    },
                },
                activityTrend: {
                    type: "line",
                    data: {
                        labels: trainerData.activityTrend?.labels ?? [],
                        datasets: [
                            {
                                label: "Nouvelles inscriptions",
                                data: trainerData.activityTrend?.values ?? [],
                                borderColor: "#059669",
                                backgroundColor: "rgba(5, 150, 105, 0.14)",
                                fill: true,
                                tension: 0.36,
                                borderWidth: 2.5,
                                pointRadius: 3.5,
                            },
                        ],
                    },
                    options: {
                        ...sharedOptions,
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: textColor }, grid: { color: gridColor } },
                        },
                    },
                },
            };

            Object.entries(trainerConfigs).forEach(([chartName, config]) => {
                const canvas = section.querySelector(`[data-trainer-chart="${chartName}"]`);
                if (!(canvas instanceof HTMLCanvasElement) || !canvas.isConnected) {
                    return;
                }
                const existing = Chart.getChart(canvas);
                if (existing) {
                    existing.data = config.data;
                    existing.options = config.options;
                    existing.update("none");
                } else {
                    new Chart(canvas, config);
                }

                window.requestAnimationFrame(() => {
                    if (canvas.isConnected) {
                        Chart.getChart(canvas)?.resize();
                    }
                });
            });
        });
    });
}

function observeLearnerDashboardCharts() {
    if (learnerDashboardDomObserver || typeof MutationObserver === "undefined" || !document.documentElement) {
        return;
    }

    const chartSectionSelector = `${learnerDashboardChartSelector}, [data-trainer-dashboard-charts]`;

    learnerDashboardDomObserver = new MutationObserver((mutations) => {
        const affectedSections = new Set();
        const collectSections = (node) => {
            if (!(node instanceof Element)) {
                return;
            }

            const matchingSection = node.matches(chartSectionSelector) ? node : node.closest(chartSectionSelector);

            if (matchingSection) {
                affectedSections.add(matchingSection);
            }

            node.querySelectorAll(chartSectionSelector).forEach((section) => affectedSections.add(section));
        };

        mutations.forEach((mutation) => {
            if (mutation.type === "attributes") {
                collectSections(mutation.target);
                return;
            }

            mutation.addedNodes.forEach(collectSections);
        });

        affectedSections.forEach((section) => renderLearnerDashboardCharts(section));
    });

    learnerDashboardDomObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ["data-learning-dashboard-charts", "data-trainer-dashboard-charts", "data-chart-data"],
        childList: true,
        subtree: true,
    });
}

observeLearnerDashboardCharts();

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => renderLearnerDashboardCharts(), { once: true });
} else {
    renderLearnerDashboardCharts();
}

document.addEventListener("livewire:navigated", () => renderLearnerDashboardCharts());
document.addEventListener("livewire:navigating", () => {
    document.querySelectorAll(`${learnerDashboardChartSelector}, [data-trainer-dashboard-charts]`).forEach((section) => {
        learnerDashboardSectionRenderTokens.set(section, (learnerDashboardSectionRenderTokens.get(section) ?? 0) + 1);
    });

    document.querySelectorAll(`${learnerDashboardChartSelector} canvas[data-dashboard-chart], [data-trainer-dashboard-charts] canvas[data-trainer-chart]`).forEach((canvas) => {
        learnerDashboardChartClass?.getChart(canvas)?.destroy();
    });
});
window.addEventListener("pageshow", () => renderLearnerDashboardCharts());
document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") {
        renderLearnerDashboardCharts();
    }
});
document.addEventListener("livewire:init", attachLearnerDashboardMorphHook, { once: true });

attachLearnerDashboardMorphHook();
