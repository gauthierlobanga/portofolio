let apexChartsPromise;

function loadApexCharts() {
    apexChartsPromise ??= import("apexcharts")
        .then(({ default: ApexCharts }) => ApexCharts)
        .catch((error) => {
            apexChartsPromise = null;
            throw error;
        });

    return apexChartsPromise;
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;",
    })[character]);
}

document.addEventListener("alpine:init", () => {
    const Alpine = window.Alpine;
    if (!Alpine) return;

    Alpine.data("trainerCorrectionsHeatmap", (chartData) => ({
        chart: null,
        chartData,
        renderToken: 0,
        chartObserver: null,
        themeObserver: null,
        resizeObserver: null,
        lastHeight: null,

        init() {
            this.render();

            this.themeObserver = new MutationObserver(() => this.refreshTheme());
            this.themeObserver.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ["class"],
            });

            this.resizeObserver = new ResizeObserver(() => this.resizeChart());
            this.resizeObserver.observe(this.$el);
        },

        async render(retry = 0, isVisible = false) {
            const token = ++this.renderToken;
            const element = this.$refs.chart;

            if (!this.$el.isConnected || !element) {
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
                    this.render(retry, true);
                }, { rootMargin: "180px 0px", threshold: 0.01 });

                this.chartObserver.observe(element);

                return;
            }

            let ApexCharts;

            try {
                ApexCharts = await loadApexCharts();
            } catch {
                if (retry < 2 && this.$el.isConnected) {
                    window.setTimeout(() => this.render(retry + 1, true), 350 * (retry + 1));
                }

                return;
            }

            await new Promise((resolve) => window.requestAnimationFrame(resolve));

            if (token !== this.renderToken || !this.$el.isConnected || !element) return;

            this.chart?.destroy();
            this.chart = new ApexCharts(element, this.options());

            try {
                await this.chart.render();
                this.lastHeight = this.chartHeight();
            } catch {
                this.chart?.destroy();
                this.chart = null;
            }
        },

        options() {
            const theme = this.theme();
            const component = this;

            return {
                series: this.chartData.series,
                chart: {
                    type: "heatmap",
                    height: this.chartHeight(),
                    background: "transparent",
                    foreColor: theme.text,
                    parentHeightOffset: 0,
                    toolbar: { show: false },
                    animations: { enabled: false },
                    redrawOnParentResize: true,
                    redrawOnWindowResize: true,
                },
                theme: { mode: theme.mode },
                dataLabels: { enabled: false },
                stroke: {
                    width: 2,
                    colors: [theme.background],
                },
                plotOptions: {
                    heatmap: {
                        radius: 5,
                        enableShades: false,
                        shadeIntensity: 0.5,
                        colorScale: { ranges: theme.ranges },
                    },
                },
                xaxis: {
                    type: "category",
                    labels: {
                        rotate: 0,
                        trim: false,
                        hideOverlappingLabels: false,
                        style: { colors: theme.text, fontSize: "10px" },
                        formatter(value) {
                            const key = String(value).startsWith("week-") ? String(value) : `week-${value}`;

                            return component.chartData.monthLabels[key] ?? "";
                        },
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    tooltip: { enabled: false },
                },
                yaxis: {
                    labels: {
                        show: true,
                        maxWidth: 68,
                        style: { colors: theme.text, fontSize: "10px" },
                        formatter(value) {
                            return String(value).slice(0, 3);
                        },
                    },
                },
                grid: {
                    show: false,
                    padding: { top: 8, right: 4, bottom: 0, left: 0 },
                },
                legend: { show: false },
                tooltip: {
                    enabled: true,
                    followCursor: false,
                    fixed: {
                        enabled: true,
                        position: "topRight",
                        offsetX: -8,
                        offsetY: 8,
                    },
                    custom({ seriesIndex, dataPointIndex }) {
                        const activity = component.chartData.series[seriesIndex]?.data[dataPointIndex]?.activity;

                        if (!activity) return "";

                        const tooltipTheme = component.theme();
                        const title = escapeHtml(activity.dateLabel);

                        if (!activity.inYear) {
                            return `<div style="width:228px;max-width:calc(100vw - 24px);padding:10px 11px;border:1px solid ${tooltipTheme.border};border-radius:12px;background:${tooltipTheme.background};color:${tooltipTheme.text};font:500 11px/1.45 system-ui,sans-serif"><strong>${title}</strong><div style="margin-top:4px;color:${tooltipTheme.text}">En dehors de l’année sélectionnée</div></div>`;
                        }

                        const checkIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="m8.5 12.5 2.2 2.2 4.8-5"></path></svg>';
                        const retryIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5"></path><path d="M4.9 16a8 8 0 0 0 13.2 1.5L20 12M4 12l1.9-5.5A8 8 0 0 1 18.6 8"></path></svg>';
                        const totalIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 4.5V3h6v1.5M9 13l2 2 4-4"></path></svg>';
                        const rows = [
                            {
                                label: "Notes publiées",
                                count: activity.gradedCount,
                                icon: checkIcon,
                                color: component.isDarkTheme() ? "#34d399" : "#047857",
                            },
                            {
                                label: "Reprises demandées",
                                count: activity.reworkCount,
                                icon: retryIcon,
                                color: component.isDarkTheme() ? "#fbbf24" : "#b45309",
                            },
                            {
                                label: "Total des corrections",
                                count: activity.count,
                                icon: totalIcon,
                                color: component.isDarkTheme() ? "#a4b8b0" : "#587068",
                            },
                        ];
                        const rowsMarkup = rows.map((row) => {
                            const count = new Intl.NumberFormat("fr-FR").format(row.count);
                            const background = row.color + "18";

                            return `<div style="display:flex;min-width:0;flex-direction:column;align-items:center;gap:5px;border:1px solid ${tooltipTheme.border};border-radius:9px;padding:7px 4px;text-align:center"><span style="display:flex;align-items:center;gap:5px"><span style="display:grid;width:22px;height:22px;place-items:center;border-radius:7px;background:${background};color:${row.color}">${row.icon}</span><strong style="color:${row.color};font-size:12px">${count}</strong></span><span style="color:${tooltipTheme.text};font-size:9px;font-weight:600;line-height:1.25">${row.label}</span></div>`;
                        }).join("");

                        return `<div style="box-sizing:border-box;width:228px;max-width:calc(100vw - 24px);white-space:normal;padding:10px;border:1px solid ${tooltipTheme.border};border-radius:12px;background:${tooltipTheme.background};box-shadow:0 8px 22px rgba(0,0,0,.15);color:${tooltipTheme.text};font:500 11px/1.45 system-ui,sans-serif"><strong style="display:block;padding:0 2px 7px;border-bottom:1px solid ${tooltipTheme.border};font-size:12px;font-weight:700">${title}</strong><div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;padding-top:8px">${rowsMarkup}</div></div>`;
                    },
                },
                states: {
                    hover: { filter: { type: "none" } },
                    active: { filter: { type: "none" } },
                },
            };
        },

        theme() {
            const isDark = document.documentElement.classList.contains("dark");

            return {
                mode: isDark ? "dark" : "light",
                text: isDark ? "#9aada6" : "#64776f",
                background: isDark ? "#0c1815" : "#ffffff",
                border: isDark ? "rgba(154, 173, 166, 0.24)" : "rgba(100, 119, 111, 0.2)",
                ranges: [
                    { from: 0, to: 0, name: "Aucune", color: isDark ? "#14231e" : "#edf3f0" },
                    { from: 1, to: 1, name: "1 correction", color: isDark ? "#064e3b" : "#bbf7d0" },
                    { from: 2, to: 2, name: "2 à 3 corrections", color: isDark ? "#047857" : "#4ade80" },
                    { from: 3, to: 3, name: "4 à 6 corrections", color: isDark ? "#10b981" : "#10b981" },
                    { from: 4, to: 4, name: "7 corrections ou plus", color: isDark ? "#6ee7b7" : "#047857" },
                ],
            };
        },

        isDarkTheme() {
            return document.documentElement.classList.contains("dark");
        },

        chartHeight() {
            const width = this.$el.clientWidth || 672;
            const weeks = this.chartData.series[0]?.data.length || 52;

            return Math.max(164, Math.min(248, Math.round(((width - 72) * 7) / weeks + 72)));
        },

        resizeChart() {
            if (!this.chart) return;

            const height = this.chartHeight();

            if (height === this.lastHeight) return;

            this.lastHeight = height;
            this.chart.updateOptions({ chart: { height } }, false, false);
        },

        refreshTheme() {
            if (!this.chart) return;

            const theme = this.theme();

            this.chart.updateOptions({
                chart: { foreColor: theme.text },
                theme: { mode: theme.mode },
                xaxis: { labels: { style: { colors: theme.text } } },
                yaxis: { labels: { style: { colors: theme.text } } },
                stroke: { colors: [theme.background] },
                plotOptions: { heatmap: { colorScale: { ranges: theme.ranges } } },
            }, false, false);
        },

        destroy() {
            this.renderToken++;
            this.chartObserver?.disconnect();
            this.themeObserver?.disconnect();
            this.resizeObserver?.disconnect();
            this.chart?.destroy();
            this.chart = null;
        },
    }));
});
