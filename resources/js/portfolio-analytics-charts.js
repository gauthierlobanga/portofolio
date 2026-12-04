const selector = "[data-portfolio-activity-chart]";
const charts = new Map();
const numberFormatter = new Intl.NumberFormat("fr-FR");
let chartModulePromise;
let mountFrame = null;
let isNavigating = false;
let livewireMorphHookRegistered = false;

window.filamentChartJsGlobalPlugins ??= [];
window.filamentChartJsGlobalPlugins.push({
    id: "gaudev-reduced-motion",
    beforeInit(chart) {
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            chart.options.animation = false;
        }
    },
});

function loadChartModule() {
    chartModulePromise ??= import("chart.js/auto").catch((error) => {
        chartModulePromise = null;
        throw error;
    });

    return chartModulePromise;
}

function isDarkMode() {
    return document.documentElement.classList.contains("dark");
}

function chartTheme() {
    const dark = isDarkMode();

    return {
        text: dark ? "#9aada6" : "#64776f",
        background: dark ? "#0c1815" : "#ffffff",
        border: dark ? "rgba(154, 173, 166, 0.18)" : "rgba(100, 119, 111, 0.18)",
    };
}

function readChartData(element) {
    try {
        const data = JSON.parse(element.dataset.portfolioActivityChart ?? "{}");

        if (!Array.isArray(data.labels) || !Array.isArray(data.series)) {
            return null;
        }

        return data;
    } catch {
        return null;
    }
}

function syncChart(element) {
    const entry = charts.get(element);
    const data = readChartData(element);

    if (!entry?.chart || !data) {
        return;
    }

    const theme = chartTheme();

    entry.chart.data.labels = data.labels;
    entry.chart.data.datasets = data.series.map((series) => ({
        label: series.label,
        data: series.data,
        borderColor: series.color,
        backgroundColor: `${series.color}1a`,
        pointBackgroundColor: series.color,
        pointBorderColor: theme.background,
        pointBorderWidth: 2,
        pointRadius: (context) => context.dataIndex === context.dataset.data.length - 1 ? 3 : 0,
        pointHoverRadius: 6,
        pointHitRadius: 14,
        borderWidth: 2.5,
        borderCapStyle: "round",
        borderJoinStyle: "round",
        fill: true,
        tension: 0.36,
        spanGaps: true,
    }));

    entry.chart.options.color = theme.text;
    entry.chart.options.scales.x.ticks.color = theme.text;
    entry.chart.options.scales.y.ticks.color = theme.text;
    entry.chart.options.plugins.tooltip.backgroundColor = theme.background;
    entry.chart.options.plugins.tooltip.titleColor = theme.text;
    entry.chart.options.plugins.tooltip.bodyColor = theme.text;
    entry.chart.options.plugins.tooltip.borderColor = theme.border;
    entry.chart.update();
}

async function initializeChart(element, retry = 0) {
    const canvas = element.querySelector("[data-portfolio-activity-canvas]");
    const data = readChartData(element);

    if (!(canvas instanceof HTMLCanvasElement) || !data) {
        return;
    }

    const existingEntry = charts.get(element);

    if (existingEntry?.canvas === canvas && canvas.isConnected) {
        syncChart(element);

        return;
    }

    if (existingEntry) {
        existingEntry.observer?.disconnect();
        existingEntry.revealObserver?.disconnect();
        existingEntry.chart?.destroy();
        charts.delete(element);
    }

    const entry = { chart: null, observer: null, revealObserver: null, canvas };
    charts.set(element, entry);

    const createChart = async (attempt = 0) => {
        if (charts.get(element) !== entry || !element.isConnected || !canvas.isConnected) {
            return;
        }

        let Chart;

        try {
            ({ default: Chart } = await loadChartModule());
        } catch {
            if (attempt < 2 && charts.get(element) === entry && element.isConnected) {
                window.setTimeout(() => createChart(attempt + 1), 350 * (attempt + 1));
            } else if (charts.get(element) === entry) {
                charts.delete(element);
            }

            return;
        }

        await new Promise((resolve) => window.requestAnimationFrame(resolve));

        if (charts.get(element) !== entry || !element.isConnected || !canvas.isConnected) {
            if (charts.get(element) === entry) {
                charts.delete(element);
            }

            return;
        }

        Chart.getChart(canvas)?.destroy();
        const theme = chartTheme();
        entry.chart = new Chart(canvas, {
            type: "line",
            data: {
                labels: [],
                datasets: [],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                normalized: true,
                animation: {
                    duration: 900,
                    easing: "easeOutQuart",
                },
                interaction: {
                    mode: "index",
                    intersect: false,
                },
                color: theme.text,
                layout: {
                    padding: {
                        top: 8,
                        right: 8,
                    },
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: theme.background,
                        titleColor: theme.text,
                        bodyColor: theme.text,
                        borderColor: theme.border,
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        displayColors: true,
                        usePointStyle: true,
                        callbacks: {
                            label(context) {
                                return `${context.dataset.label} : ${numberFormatter.format(Number(context.raw ?? 0))}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        border: {
                            display: false,
                        },
                        ticks: {
                            color: theme.text,
                            autoSkip: true,
                            maxTicksLimit: 9,
                            maxRotation: 0,
                            padding: 10,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: false,
                        },
                        border: {
                            display: false,
                        },
                        ticks: {
                            color: theme.text,
                            precision: 0,
                            maxTicksLimit: 5,
                            padding: 10,
                        },
                    },
                },
            },
        });

        entry.observer = new MutationObserver(() => syncChart(element));
        entry.observer.observe(element, {
            attributes: true,
            attributeFilter: ["data-portfolio-activity-chart"],
        });

        syncChart(element);
        window.requestAnimationFrame(() => {
            if (charts.get(element) === entry) {
                entry.chart?.resize();
            }
        });
    };

    if ("IntersectionObserver" in window) {
        entry.revealObserver = new IntersectionObserver((entries, observer) => {
            if (!entries.some((visibleEntry) => visibleEntry.isIntersecting)) {
                return;
            }

            observer.disconnect();
            entry.revealObserver = null;
            createChart();
        }, { rootMargin: "180px 0px", threshold: 0.01 });

        entry.revealObserver.observe(element);

        return;
    }

    createChart();
}

function disposeCharts() {
    for (const [element, entry] of charts) {
        entry.observer?.disconnect();
        entry.revealObserver?.disconnect();
        entry.chart?.destroy();
        charts.delete(element);
    }
}

function mountCharts() {
    if (isNavigating) {
        return;
    }

    for (const [element, entry] of charts) {
        if (element.isConnected) {
            continue;
        }

        entry.observer?.disconnect();
        entry.revealObserver?.disconnect();
        entry.chart?.destroy();
        charts.delete(element);
    }

    document.querySelectorAll(selector).forEach(initializeChart);
}

function scheduleMountCharts() {
    if (mountFrame !== null || isNavigating) {
        return;
    }

    mountFrame = window.requestAnimationFrame(() => {
        mountFrame = null;
        mountCharts();
    });
}

function attachLivewireMorphHook() {
    const livewire = window.Livewire;

    if (livewireMorphHookRegistered || typeof livewire?.hook !== "function") {
        return;
    }

    livewireMorphHookRegistered = true;
    livewire.hook("morphed", ({ el }) => {
        if (el.matches?.(selector) || el.querySelector?.(selector)) {
            scheduleMountCharts();
        }
    });
}

function observeChartContainers() {
    if (!document.body) {
        return;
    }

    new MutationObserver(scheduleMountCharts).observe(document.body, {
        childList: true,
        subtree: true,
    });
}

function refreshChartTheme() {
    for (const element of charts.keys()) {
        syncChart(element);
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
        observeChartContainers();
        mountCharts();
    }, { once: true });
} else {
    observeChartContainers();
    mountCharts();
}

document.addEventListener("livewire:navigating", () => {
    isNavigating = true;
    disposeCharts();
});
document.addEventListener("livewire:navigated", () => {
    isNavigating = false;
    mountCharts();
});
document.addEventListener("livewire:init", attachLivewireMorphHook, { once: true });

attachLivewireMorphHook();

new MutationObserver(refreshChartTheme).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ["class"],
});
