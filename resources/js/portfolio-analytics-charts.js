const selector = "[data-portfolio-activity-chart], [data-portfolio-bar-chart]";
const analyticsPageSelector = "[data-portfolio-analytics-page]";
const analyticsLayoutScrollTargets = "html, body, .fi-body, .fi-layout, .fi-main-ctn, .fi-main, .fi-page, .fi-page-main, .fi-page-content, [data-portfolio-analytics-page]";
const progressSelector = "[data-analytics-progress]";
const progressFillSelector = "[data-analytics-progress-fill]";
const charts = new Map();
const observedProgressBars = new Set();
const revealedProgressBars = new WeakSet();
const numberFormatter = new Intl.NumberFormat("fr-FR");
const barValueLabelsPlugin = {
    id: "gaudev-bar-value-labels",
    afterDatasetsDraw(chart) {
        if (chart.config.type !== "bar") {
            return;
        }

        const { ctx } = chart;
        const theme = chartTheme();

        ctx.save();
        ctx.font = '600 11px ui-sans-serif, system-ui, sans-serif';
        ctx.textBaseline = "middle";

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            if (!chart.isDatasetVisible(datasetIndex)) {
                return;
            }

            const meta = chart.getDatasetMeta(datasetIndex);

            meta.data.forEach((bar, dataIndex) => {
                const value = Number(dataset.data[dataIndex] ?? 0);
                const label = dataset.valueLabels?.[dataIndex] ?? numberFormatter.format(value);
                const { x, y, base } = bar.getProps(["x", "y", "base"], true);
                const width = ctx.measureText(label).width;

                if (chart.options.indexAxis === "x") {
                    const isNearTop = y - 8 <= chart.chartArea.top;
                    ctx.textAlign = "center";
                    ctx.fillStyle = isNearTop ? "#ffffff" : theme.text;
                    ctx.fillText(label, x, isNearTop ? chart.chartArea.top + 12 : y - 8);

                    return;
                }

                const outsideX = x + 8;

                if (outsideX + width <= chart.width - 6) {
                    ctx.fillStyle = theme.text;
                    ctx.textAlign = "left";
                    ctx.fillText(label, outsideX, y);

                    return;
                }

                if (x - base >= width + 14) {
                    ctx.fillStyle = "#ffffff";
                    ctx.textAlign = "right";
                    ctx.fillText(label, x - 7, y);
                }
            });
        });

        ctx.restore();
    },
};
const doughnutCenterLabelPlugin = {
    id: "gaudev-doughnut-center-label",
    afterDatasetsDraw(chart) {
        if (chart.config.type !== "doughnut") {
            return;
        }

        const total = Number(chart.data.datasets[0]?.totalValue ?? 0);
        const { ctx, chartArea } = chart;
        const centerX = (chartArea.left + chartArea.right) / 2;
        const centerY = (chartArea.top + chartArea.bottom) / 2;

        ctx.save();
        ctx.fillStyle = chartTheme().text;
        ctx.font = '600 12px ui-sans-serif, system-ui, sans-serif';
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(numberFormatter.format(total), centerX, centerY);
        ctx.restore();
    },
};
let chartModulePromise;
let mountFrame = null;
let isNavigating = false;
let livewireMorphHookRegistered = false;
let progressObserver = null;

function resetAnalyticsHorizontalScroll() {
    if (!document.querySelector(analyticsPageSelector)) {
        return;
    }

    if (window.scrollX !== 0) {
        window.scrollTo({ left: 0, top: window.scrollY, behavior: "auto" });
    }

    document.querySelectorAll(analyticsLayoutScrollTargets).forEach((element) => {
        if (element.scrollLeft !== 0) {
            element.scrollLeft = 0;
        }
    });
}

function scheduleAnalyticsHorizontalScrollReset() {
    window.requestAnimationFrame(resetAnalyticsHorizontalScroll);
}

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

function progressTarget(element) {
    const value = Number.parseFloat(element.dataset.analyticsProgress ?? "0");

    return Math.max(0, Math.min(100, Number.isFinite(value) ? value : 0));
}

function revealProgressBar(element) {
    const fill = element.querySelector(progressFillSelector);

    if (!(fill instanceof HTMLElement)) {
        return;
    }

    const target = `${progressTarget(element)}%`;

    if (revealedProgressBars.has(element)) {
        fill.style.transition = "none";
        fill.style.width = target;

        return;
    }

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches || !("IntersectionObserver" in window)) {
        revealedProgressBars.add(element);
        fill.style.width = target;

        return;
    }

    if (!progressObserver) {
        progressObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                const progressElement = entry.target;
                const progressFill = progressElement.querySelector(progressFillSelector);

                observer.unobserve(progressElement);
                observedProgressBars.delete(progressElement);
                revealedProgressBars.add(progressElement);

                if (!(progressFill instanceof HTMLElement)) {
                    return;
                }

                window.requestAnimationFrame(() => {
                    if (!progressElement.isConnected) {
                        return;
                    }

                    progressFill.style.width = `${progressTarget(progressElement)}%`;
                    window.setTimeout(() => {
                        if (progressElement.isConnected) {
                            progressFill.style.transition = "none";
                        }
                    }, 1100);
                });
            });
        }, { threshold: 0.15 });
    }

    if (!observedProgressBars.has(element)) {
        observedProgressBars.add(element);
        progressObserver.observe(element);
    }
}

function mountProgressBars(root = document) {
    observedProgressBars.forEach((element) => {
        if (element.isConnected) {
            return;
        }

        progressObserver?.unobserve(element);
        observedProgressBars.delete(element);
    });

    const elements = [];

    if (root instanceof Element && root.matches(progressSelector)) {
        elements.push(root);
    }

    root.querySelectorAll?.(progressSelector).forEach((element) => elements.push(element));
    elements.forEach(revealProgressBar);
}

function disposeProgressBars() {
    observedProgressBars.forEach((element) => progressObserver?.unobserve(element));
    observedProgressBars.clear();
    progressObserver?.disconnect();
    progressObserver = null;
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
        const data = JSON.parse(element.dataset.portfolioBarChart ?? element.dataset.portfolioActivityChart ?? "{}");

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
    const isBarChart = data.type === "bar";
    const isVerticalBarChart = isBarChart && data.orientation === "vertical";
    const isDoughnutChart = data.type === "doughnut";

    entry.chart.data.labels = data.labels;
    entry.chart.data.datasets = data.series.map((series) => {
        const dataset = {
            label: series.label,
            data: series.data,
            borderColor: isDoughnutChart ? theme.background : (series.colors ?? series.color),
            backgroundColor: series.colors ?? (isBarChart ? series.color : `${series.color}1a`),
            pointBackgroundColor: series.color,
            pointBorderColor: theme.background,
            pointBorderWidth: 2,
            pointRadius: (context) => context.dataIndex === context.dataset.data.length - 1 ? 3 : 0,
            pointHoverRadius: 6,
            pointHitRadius: 10,
            borderWidth: isDoughnutChart ? 2 : (isBarChart ? 0 : 1.5),
            borderCapStyle: "round",
            borderJoinStyle: "round",
            borderRadius: 0,
            borderSkipped: false,
            barPercentage: isBarChart ? (isVerticalBarChart ? 0.5 : 0.65) : undefined,
            categoryPercentage: isBarChart ? 0.7 : undefined,
            maxBarThickness: isBarChart ? (isVerticalBarChart ? 42 : 12) : undefined,
            fill: !isBarChart,
            tension: 0.36,
            spanGaps: true,
            yAxisID: series.axisId ?? "y",
            hidden: series.hidden ?? false,
        };

        dataset.visitors = series.visitors ?? [];
        dataset.percentages = series.percentages ?? [];
        dataset.valueLabels = series.valueLabels ?? [];
        dataset.totalValue = series.totalValue ?? 0;
        dataset.cutout = "68%";
        dataset.unit = series.unit ?? data.unit ?? "";
        dataset.fill = series.fill ?? !isBarChart;

        return dataset;
    });

    entry.chart.options.color = theme.text;
    entry.chart.options.indexAxis = isBarChart && !isVerticalBarChart ? "y" : "x";
    if (entry.chart.options.scales?.x) {
        entry.chart.options.scales.x.ticks.color = theme.text;
    }
    if (entry.chart.options.scales?.y) {
        entry.chart.options.scales.y.ticks.color = theme.text;
    }
    entry.chart.options.plugins.tooltip.backgroundColor = theme.background;
    entry.chart.options.plugins.tooltip.titleColor = theme.text;
    entry.chart.options.plugins.tooltip.bodyColor = theme.text;
    entry.chart.options.plugins.tooltip.borderColor = theme.border;
    entry.chart.update();
}

async function initializeChart(element, retry = 0) {
    const canvas = element.querySelector("[data-portfolio-chart-canvas], [data-portfolio-activity-canvas]");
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
        const isBarChart = data.type === "bar";
        const isVerticalBarChart = isBarChart && data.orientation === "vertical";
        const isDoughnutChart = data.type === "doughnut";
        const scales = isDoughnutChart ? {} : {
            x: {
                beginAtZero: isBarChart && !isVerticalBarChart,
                grid: { display: false },
                border: { display: false },
                ticks: {
                    color: theme.text,
                    font: { size: 12, weight: '500' },
                    autoSkip: true,
                    maxTicksLimit: isBarChart && !isVerticalBarChart ? 5 : (isVerticalBarChart ? 4 : 9),
                    maxRotation: 0,
                    padding: 8,
                    callback(value) {
                        return isBarChart && !isVerticalBarChart
                            ? numberFormatter.format(Number(value))
                            : this.getLabelForValue(value);
                    },
                },
            },
            y: {
                beginAtZero: !isBarChart || isVerticalBarChart,
                grid: { display: false },
                border: { display: false },
                ticks: {
                    color: theme.text,
                    font: { size: 12, weight: '500' },
                    precision: isBarChart ? undefined : 0,
                    maxTicksLimit: isBarChart && !isVerticalBarChart ? 10 : 5,
                    padding: isBarChart && !isVerticalBarChart ? 6 : 10,
                    callback(value) {
                        if (isVerticalBarChart) {
                            return numberFormatter.format(Number(value));
                        }

                        if (!isBarChart) {
                            return this.getLabelForValue(value);
                        }

                        const label = this.getLabelForValue(value);

                        return label.length > 24 ? `${label.slice(0, 23)}…` : label;
                    },
                },
            },
        };

        for (const axis of data.axes ?? []) {
            scales[axis.id] = {
                type: "linear",
                position: axis.position ?? "right",
                display: axis.display ?? false,
                beginAtZero: axis.beginAtZero ?? true,
                grid: { display: false },
                border: { display: false },
                ticks: { display: false, color: theme.text },
            };
        }

        entry.chart = new Chart(canvas, {
            type: data.type ?? "line",
            data: {
                labels: [],
                datasets: [],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                devicePixelRatio: Math.min(window.devicePixelRatio || 1, 2),
                normalized: true,
                indexAxis: isBarChart && !isVerticalBarChart ? "y" : "x",
                animation: window.matchMedia("(prefers-reduced-motion: reduce)").matches
                    ? false
                    : { duration: 300, easing: "easeOutQuart" },
                interaction: {
                    mode: "index",
                    intersect: false,
                },
                color: theme.text,
                layout: {
                    padding: {
                        top: isVerticalBarChart ? 20 : 8,
                        right: isBarChart && !isVerticalBarChart ? 46 : 8,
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
                        cornerRadius: 0,
                        titleFont: { size: 13, weight: '600' },
                        bodyFont: { size: 12, weight: '500' },
                        displayColors: true,
                        usePointStyle: true,
                        callbacks: {
                            title(context) {
                                return context[0]?.label ?? "";
                            },
                            label(context) {
                                const value = numberFormatter.format(Number(context.raw ?? 0));
                                const percentage = context.dataset.percentages?.[context.dataIndex];
                                const unit = context.dataset.unit ? ` ${context.dataset.unit}` : "";

                                return isDoughnutChart
                                    ? `${context.label} : ${value} (${numberFormatter.format(Number(percentage ?? 0))} %)`
                                    : `${context.dataset.label} : ${value}${unit}`;
                            },
                            afterLabel(context) {
                                if (isDoughnutChart) {
                                    return [];
                                }

                                const index = context.dataIndex;
                                const lines = [];
                                const visitors = context.dataset.visitors?.[index];
                                const percentage = context.dataset.percentages?.[index];

                                if (visitors !== undefined) {
                                    lines.push(`${numberFormatter.format(Number(visitors))} visiteurs uniques`);
                                }

                                if (percentage !== undefined) {
                                    lines.push(`${numberFormatter.format(Number(percentage))} % du total`);
                                }

                                return lines;
                            },
                        },
                    },
                },
                scales,
            },
            plugins: [barValueLabelsPlugin, doughnutCenterLabelPlugin],
        });

        entry.observer = new MutationObserver(() => syncChart(element));
        entry.observer.observe(element, {
            attributes: true,
            attributeFilter: ["data-portfolio-activity-chart", "data-portfolio-bar-chart"],
        });

        syncChart(element);
        window.requestAnimationFrame(() => {
            if (charts.get(element) === entry) {
                entry.chart?.resize();
                scheduleAnalyticsHorizontalScrollReset();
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
        mountProgressBars(el);

        if (el.matches?.(selector) || el.querySelector?.(selector)) {
            scheduleMountCharts();
        }
    });
}

function observeChartContainers() {
    if (!document.body) {
        return;
    }

    new MutationObserver(() => {
        scheduleMountCharts();
        mountProgressBars();
    }).observe(document.body, {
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
        mountProgressBars();
        scheduleAnalyticsHorizontalScrollReset();
    }, { once: true });
} else {
    observeChartContainers();
    mountCharts();
    mountProgressBars();
    scheduleAnalyticsHorizontalScrollReset();
}

window.addEventListener("pageshow", scheduleAnalyticsHorizontalScrollReset);
window.addEventListener("resize", scheduleAnalyticsHorizontalScrollReset, { passive: true });

document.addEventListener("livewire:navigating", () => {
    isNavigating = true;
    disposeCharts();
    disposeProgressBars();
});
document.addEventListener("livewire:navigated", () => {
    isNavigating = false;
    mountCharts();
    mountProgressBars();
    scheduleAnalyticsHorizontalScrollReset();
});
document.addEventListener("livewire:init", attachLivewireMorphHook, { once: true });

attachLivewireMorphHook();

new MutationObserver(refreshChartTheme).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ["class"],
});
