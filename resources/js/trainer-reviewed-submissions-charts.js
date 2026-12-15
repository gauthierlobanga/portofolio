let chartModulePromise;
const chartInstances = new WeakMap();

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

    Alpine.data("trainerCorrectionActivityChart", (data) => ({
        renderToken: 0,
        chartObserver: null,
        themeObserver: null,
        resizeObserver: null,
        resizeFrame: null,
        tooltip: {
            visible: false,
            pinned: false,
            title: "",
            entries: [],
            total: 0,
            left: 0,
            top: 0,
            placement: "above",
        },

        init() {
            this.render(data);

            this.resizeObserver = new ResizeObserver(() => this.scheduleResize());
            this.resizeObserver.observe(this.$el);
            if (this.$refs.canvas?.parentElement) {
                this.resizeObserver.observe(this.$refs.canvas.parentElement);
            }

            this.themeObserver = new MutationObserver(() => this.refreshTheme());
            this.themeObserver.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ["class"],
            });
        },

        async render(chartData, retry = 0, isVisible = false) {
            const token = ++this.renderToken;
            const canvas = this.$refs.canvas;

            if (!this.$el.isConnected || !(canvas instanceof HTMLCanvasElement)) {
                return;
            }

            this.chartObserver?.disconnect();

            if (!isVisible && "IntersectionObserver" in window) {
                this.chartObserver = new IntersectionObserver((entries, observer) => {
                    if (!entries.some((entry) => entry.isIntersecting)) {
                        return;
                    }

                    observer.disconnect();
                    this.chartObserver = null;
                    this.render(chartData, retry, true);
                }, { rootMargin: "180px 0px", threshold: 0.01 });

                this.chartObserver.observe(canvas);

                return;
            }

            let Chart;

            try {
                ({ default: Chart } = await loadChartModule());
            } catch {
                if (retry < 2 && this.$el.isConnected) {
                    window.setTimeout(() => this.render(chartData, retry + 1, true), 350 * (retry + 1));
                }

                return;
            }

            await new Promise((resolve) => window.requestAnimationFrame(resolve));

            if (token !== this.renderToken || !this.$el.isConnected || !(canvas instanceof HTMLCanvasElement)) {
                return;
            }

            Chart.getChart(canvas)?.destroy();

            const theme = this.theme();
            const component = this;
            const chart = new Chart(canvas, {
                type: "bar",
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: "Notes publiées",
                            data: chartData.graded,
                            backgroundColor: theme.graded,
                            borderColor: theme.graded,
                            borderRadius: 5,
                            borderSkipped: false,
                            maxBarThickness: 30,
                        },
                        {
                            label: "Reprises demandées",
                            data: chartData.rework,
                            backgroundColor: theme.rework,
                            borderColor: theme.rework,
                            borderRadius: 5,
                            borderSkipped: false,
                            maxBarThickness: 30,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    normalized: true,
                    animation: false,
                    interaction: {
                        mode: "index",
                        intersect: false,
                    },
                    onHover(event, activeElements) {
                        if (event.native?.target) {
                            event.native.target.style.cursor = activeElements.length ? "pointer" : "default";
                        }
                    },
                    onClick(event, activeElements, chart) {
                        if (activeElements.length === 0) {
                            component.dismissTooltip();

                            return;
                        }

                        component.pinTooltip(activeElements[0].datasetIndex, activeElements[0].index, chart);
                    },
                    color: theme.text,
                    plugins: {
                        legend: {
                            display: false,
                            labels: {
                                color: theme.text,
                                usePointStyle: true,
                                pointStyle: "circle",
                                boxWidth: 8,
                                boxHeight: 8,
                                padding: 20,
                            },
                        },
                        tooltip: {
                            enabled: false,
                            mode: "index",
                            intersect: false,
                            external(context) {
                                component.updateExternalTooltip(context);
                            },
                        },
                    },
                    scales: {
                        x: {
                            stacked: false,
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: theme.text,
                                maxRotation: 0,
                                autoSkip: true,
                                padding: 8,
                            },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: theme.text,
                                precision: 0,
                                maxTicksLimit: 5,
                                padding: 8,
                            },
                        },
                    },
                },
            });
            chartInstances.set(this.$el, chart);

            window.requestAnimationFrame(() => {
                if (token === this.renderToken) {
                    this.scheduleResize();
                }
            });
        },

        scheduleResize() {
            if (this.resizeFrame !== null) {
                window.cancelAnimationFrame(this.resizeFrame);
            }

            this.resizeFrame = window.requestAnimationFrame(() => {
                this.resizeFrame = null;

                const chart = chartInstances.get(this.$el);

                if (!chart || !this.$el.isConnected || this.$el.clientWidth === 0) return;

                chart.resize();
            });
        },

        theme() {
            const isDark = document.documentElement.classList.contains("dark");

            return {
                text: isDark ? "#9aada6" : "#64776f",
                background: isDark ? "#0c1815" : "#ffffff",
                border: isDark ? "rgba(154, 173, 166, 0.2)" : "rgba(100, 119, 111, 0.2)",
                graded: isDark ? "#34d399" : "#059669",
                rework: isDark ? "#fbbf24" : "#d97706",
            };
        },

        refreshTheme() {
            const chart = chartInstances.get(this.$el);

            if (!chart) return;

            const theme = this.theme();

            chart.data.datasets[0].backgroundColor = theme.graded;
            chart.data.datasets[0].borderColor = theme.graded;
            chart.data.datasets[1].backgroundColor = theme.rework;
            chart.data.datasets[1].borderColor = theme.rework;
            chart.options.color = theme.text;
            chart.options.scales.x.ticks.color = theme.text;
            chart.options.scales.y.ticks.color = theme.text;
            chart.options.plugins.legend.labels.color = theme.text;
            chart.update("none");
        },

        updateExternalTooltip({ chart, tooltip }) {
            if (this.tooltip.pinned) return;

            if (!tooltip || tooltip.opacity === 0 || !tooltip.dataPoints?.length) return;

            const entries = tooltip.dataPoints.map((point) => ({
                label: point.dataset.label,
                value: Number(point.raw ?? 0),
                color: point.dataset.backgroundColor,
            }));

            this.presentTooltip(
                tooltip.title[0] ?? "Détail mensuel",
                entries,
                chart,
                tooltip.caretX,
                tooltip.caretY,
                false,
            );
        },

        pinTooltip(datasetIndex, index, chart) {
            const entries = chart.data.datasets
                .map((dataset, currentDatasetIndex) => ({
                    label: dataset.label,
                    value: Number(dataset.data[index] ?? 0),
                    color: dataset.backgroundColor,
                    visible: chart.isDatasetVisible(currentDatasetIndex),
                }))
                .filter((entry) => entry.visible);
            const point = chart.getDatasetMeta(datasetIndex).data[index];

            if (!point) return;

            const position = point.getCenterPoint();

            this.presentTooltip(
                chart.data.labels[index],
                entries,
                chart,
                position.x,
                position.y,
                true,
            );
        },

        presentTooltip(title, entries, chart, chartX, chartY, pinned) {
            const plot = this.$refs.canvas?.parentElement;

            if (!plot) return;

            const plotBounds = plot.getBoundingClientRect();
            const canvasBounds = chart.canvas.getBoundingClientRect();
            const scaleX = chart.width > 0 ? canvasBounds.width / chart.width : 1;
            const scaleY = chart.height > 0 ? canvasBounds.height / chart.height : 1;
            const x = canvasBounds.left - plotBounds.left + (chartX * scaleX);
            const y = canvasBounds.top - plotBounds.top + (chartY * scaleY);
            const tooltipWidth = Math.min(240, Math.max(1, plotBounds.width - 16));
            const left = Math.max(tooltipWidth / 2 + 8, Math.min(plotBounds.width - tooltipWidth / 2 - 8, x));
            const estimatedTooltipHeight = 142;
            const placement = y > estimatedTooltipHeight + 12 ? "above" : "below";
            const top = placement === "above"
                ? Math.min(y, plotBounds.height - 8)
                : Math.max(8, Math.min(y, plotBounds.height - estimatedTooltipHeight - 8));
            const total = entries.reduce((sum, entry) => sum + entry.value, 0);

            this.tooltip = {
                visible: true,
                pinned,
                title,
                entries,
                total,
                left,
                top,
                placement,
            };
        },

        dismissTooltip() {
            this.tooltip.visible = false;
            this.tooltip.pinned = false;
        },

        tooltipStyle() {
            return {
                left: `${this.tooltip.left}px`,
                top: `${this.tooltip.top}px`,
                transform: this.tooltip.placement === "above"
                    ? "translate(-50%, calc(-100% - 10px))"
                    : "translate(-50%, 10px)",
            };
        },

        isDatasetVisible(datasetIndex) {
            const chart = chartInstances.get(this.$el);

            return chart ? chart.isDatasetVisible(datasetIndex) : true;
        },

        toggleDataset(datasetIndex) {
            const chart = chartInstances.get(this.$el);

            if (!chart || !chart.data.datasets[datasetIndex]) return;

            chart.setDatasetVisibility(datasetIndex, !chart.isDatasetVisible(datasetIndex));
            chart.update("none");
        },

        destroy() {
            this.renderToken++;
            this.chartObserver?.disconnect();
            this.themeObserver?.disconnect();
            this.resizeObserver?.disconnect();
            if (this.resizeFrame !== null) {
                window.cancelAnimationFrame(this.resizeFrame);
            }
            chartInstances.get(this.$el)?.destroy();
            chartInstances.delete(this.$el);
        },
    }));
});
