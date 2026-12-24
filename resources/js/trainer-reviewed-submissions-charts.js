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
        themeObserver: null,
        resizeObserver: null,
        resizeFrame: null,
        tooltipFrame: null,
        pointerMoveHandler: null,
        pointerLeaveHandler: null,
        pointerPosition: null,
        tooltip: {
            visible: false,
            title: "",
            entries: [],
            total: 0,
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

        async render(chartData, retry = 0) {
            const token = ++this.renderToken;
            const canvas = this.$refs.canvas;

            if (!this.$el.isConnected || !(canvas instanceof HTMLCanvasElement)) {
                return;
            }

            let Chart;

            try {
                ({ default: Chart } = await loadChartModule());
            } catch {
                if (retry < 2 && this.$el.isConnected) {
                    window.setTimeout(() => this.render(chartData, retry + 1), 350 * (retry + 1));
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
                    animation: {
                        duration: 450,
                        easing: "easeOutQuart",
                    },
                    interaction: {
                        mode: "index",
                        intersect: false,
                    },
                    onHover(event, activeElements) {
                        if (event.native?.target) {
                            event.native.target.style.cursor = activeElements.length ? "pointer" : "default";
                        }

                        if (event.native) {
                            component.trackPointer(event.native);
                        }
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

            this.pointerMoveHandler = (event) => this.trackPointer(event);
            this.pointerLeaveHandler = () => this.dismissTooltip();
            canvas.addEventListener("pointermove", this.pointerMoveHandler, { passive: true });
            canvas.addEventListener("pointerleave", this.pointerLeaveHandler, { passive: true });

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
            if (!tooltip || tooltip.opacity === 0 || !tooltip.dataPoints?.length) {
                this.dismissTooltip();

                return;
            }

            const entries = tooltip.dataPoints.map((point) => ({
                label: point.dataset.label,
                value: Number(point.raw ?? 0),
                color: point.dataset.backgroundColor,
            }));

            this.presentTooltip(
                tooltip.title[0] ?? "Détail mensuel",
                entries,
                this.pointerPosition ?? this.chartPointToClient(chart, tooltip.caretX, tooltip.caretY),
            );
        },

        presentTooltip(title, entries, pointerPosition = this.pointerPosition) {
            const total = entries.reduce((sum, entry) => sum + entry.value, 0);

            this.tooltip = {
                visible: true,
                title,
                entries,
                total,
            };

            if (pointerPosition) {
                this.pointerPosition = pointerPosition;
                this.scheduleTooltipPosition();
            }
        },

        chartPointToClient(chart, chartX, chartY) {
            const bounds = chart.canvas.getBoundingClientRect();

            return {
                x: bounds.left + (chart.width > 0 ? chartX * (bounds.width / chart.width) : chartX),
                y: bounds.top + (chart.height > 0 ? chartY * (bounds.height / chart.height) : chartY),
            };
        },

        trackPointer(event) {
            this.pointerPosition = {
                x: event.clientX,
                y: event.clientY,
            };

            if (this.tooltip.visible) {
                this.scheduleTooltipPosition();
            }
        },

        scheduleTooltipPosition() {
            if (this.tooltipFrame !== null) return;

            this.tooltipFrame = window.requestAnimationFrame(() => {
                this.tooltipFrame = null;

                const tooltip = this.$refs.tooltip;
                const plot = this.$refs.canvas?.parentElement;

                if (!tooltip || !plot || !this.pointerPosition || !this.tooltip.visible) return;

                const plotBounds = plot.getBoundingClientRect();
                const tooltipBounds = tooltip.getBoundingClientRect();
                const gap = 14;
                const margin = 8;
                const pointerX = this.pointerPosition.x - plotBounds.left;
                const pointerY = this.pointerPosition.y - plotBounds.top;
                let left = pointerX + gap;
                let top = pointerY + gap;

                if (left + tooltipBounds.width > plotBounds.width - margin) {
                    left = pointerX - tooltipBounds.width - gap;
                }

                if (top + tooltipBounds.height > plotBounds.height - margin) {
                    top = pointerY - tooltipBounds.height - gap;
                }

                left = Math.max(margin, Math.min(plotBounds.width - tooltipBounds.width - margin, left));
                top = Math.max(margin, Math.min(plotBounds.height - tooltipBounds.height - margin, top));

                tooltip.style.transform = `translate3d(${Math.round(left)}px, ${Math.round(top)}px, 0)`;
            });
        },

        dismissTooltip() {
            this.tooltip.visible = false;
            this.pointerPosition = null;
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
            this.themeObserver?.disconnect();
            this.resizeObserver?.disconnect();
            if (this.resizeFrame !== null) {
                window.cancelAnimationFrame(this.resizeFrame);
            }
            if (this.tooltipFrame !== null) {
                window.cancelAnimationFrame(this.tooltipFrame);
            }
            if (this.pointerMoveHandler) {
                this.$refs.canvas?.removeEventListener("pointermove", this.pointerMoveHandler);
            }
            if (this.pointerLeaveHandler) {
                this.$refs.canvas?.removeEventListener("pointerleave", this.pointerLeaveHandler);
            }
            chartInstances.get(this.$el)?.destroy();
            chartInstances.delete(this.$el);
        },
    }));
});
