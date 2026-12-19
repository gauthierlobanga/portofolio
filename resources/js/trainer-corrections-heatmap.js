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
        themeObserver: null,
        resizeObserver: null,
        scrollHandler: null,
        tooltipElement: null,
        tooltipFrame: null,
        activeTooltipKey: null,
        pointerX: null,
        pointerY: null,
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

            this.scrollHandler = () => {
                const bounds = this.$el.getBoundingClientRect();
                const pointerIsOverChart = this.pointerX !== null
                    && this.pointerY !== null
                    && this.pointerX >= bounds.left
                    && this.pointerX <= bounds.right
                    && this.pointerY >= bounds.top
                    && this.pointerY <= bounds.bottom;

                if (pointerIsOverChart) {
                    this.scheduleTooltipPosition();
                } else {
                    this.hideTooltip();
                }
            };
            window.addEventListener("scroll", this.scrollHandler, { passive: true, capture: true });
        },

        async render(retry = 0) {
            const token = ++this.renderToken;
            const element = this.$refs.chart;

            if (!this.$el.isConnected || !element) {
                return;
            }

            let ApexCharts;

            try {
                ApexCharts = await loadApexCharts();
            } catch {
                if (retry < 2 && this.$el.isConnected) {
                    window.setTimeout(() => this.render(retry + 1), 350 * (retry + 1));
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
                    events: {
                        mouseMove(event, _chartContext, config) {
                            const seriesIndex = Number(config?.seriesIndex);
                            const dataPointIndex = Number(config?.dataPointIndex);

                            if (!Number.isInteger(seriesIndex) || !Number.isInteger(dataPointIndex) || seriesIndex < 0 || dataPointIndex < 0) {
                                if (!event?.target?.closest?.(".apexcharts-heatmap-rect")) {
                                    component.hideTooltip();
                                }

                                return;
                            }

                            component.showTooltip(event, seriesIndex, dataPointIndex);
                        },
                        dataPointMouseEnter(event, _chartContext, config) {
                            component.showTooltip(event, config.seriesIndex, config.dataPointIndex);
                        },
                        mouseLeave() {
                            component.hideTooltip();
                        },
                    },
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
                    enabled: false,
                },
                states: {
                    hover: { filter: { type: "darken", value: 0.14 } },
                    active: { filter: { type: "none" } },
                },
            };
        },

        ensureTooltipElement() {
            if (this.tooltipElement && document.body.contains(this.tooltipElement)) {
                return this.tooltipElement;
            }

            const el = document.createElement("div");
            el.setAttribute("role", "tooltip");
            el.setAttribute("aria-hidden", "true");
            el.style.cssText = "position:fixed;top:0;left:0;z-index:9999;pointer-events:none;opacity:0;visibility:hidden;transition:opacity 90ms ease-out;transform:translate3d(0,0,0);will-change:transform,opacity;";
            document.body.appendChild(el);
            this.tooltipElement = el;

            return el;
        },

        buildTooltipMarkup(activity) {
            const tooltipTheme = this.theme();
            const title = escapeHtml(activity.dateLabel);

            if (!activity.inYear) {
                return `<div style="position:relative;width:220px;max-width:calc(100vw - 24px);padding:9px 11px;border:1px solid ${tooltipTheme.border};border-radius:10px;background:${tooltipTheme.background};box-shadow:0 10px 26px rgba(0,0,0,.22);color:${tooltipTheme.text};font:500 11px/1.45 system-ui,sans-serif"><strong style="display:block;font-size:11.5px;color:${this.isDarkTheme() ? "#ecfdf5" : "#064e3b"}">${title}</strong><div style="margin-top:3px;color:${tooltipTheme.text}">En dehors de l’année sélectionnée</div></div>`;
            }

            const checkIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="m8.5 12.5 2.2 2.2 4.8-5"></path></svg>';
            const retryIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5"></path><path d="M4.9 16a8 8 0 0 0 13.2 1.5L20 12M4 12l1.9-5.5A8 8 0 0 1 18.6 8"></path></svg>';
            const totalIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 4.5V3h6v1.5M9 13l2 2 4-4"></path></svg>';
            const rows = [
                {
                    label: "Notes publiées",
                    count: activity.gradedCount,
                    icon: checkIcon,
                    color: this.isDarkTheme() ? "#34d399" : "#047857",
                },
                {
                    label: "Reprises",
                    count: activity.reworkCount,
                    icon: retryIcon,
                    color: this.isDarkTheme() ? "#fbbf24" : "#b45309",
                },
                {
                    label: "Total",
                    count: activity.count,
                    icon: totalIcon,
                    color: this.isDarkTheme() ? "#a4b8b0" : "#587068",
                },
            ];
            const rowsMarkup = rows.map((row) => {
                const count = new Intl.NumberFormat("fr-FR").format(row.count);
                const background = row.color + "18";

                return `<div style="display:flex;min-width:0;flex-direction:column;align-items:center;gap:4px;border:1px solid ${tooltipTheme.border};border-radius:8px;padding:6px 4px;text-align:center"><span style="display:flex;align-items:center;gap:4px"><span style="display:grid;width:20px;height:20px;place-items:center;border-radius:6px;background:${background};color:${row.color}">${row.icon}</span><strong style="color:${row.color};font-size:12px">${count}</strong></span><span style="color:${tooltipTheme.text};font-size:9px;font-weight:600;line-height:1.2">${row.label}</span></div>`;
            }).join("");

            return `<div style="box-sizing:border-box;width:236px;max-width:calc(100vw - 24px);white-space:normal;padding:9px 10px;border:1px solid ${tooltipTheme.border};border-radius:10px;background:${tooltipTheme.background};box-shadow:0 12px 28px rgba(0,0,0,.22);color:${tooltipTheme.text};font:500 11px/1.45 system-ui,sans-serif"><strong style="display:block;padding:0 2px 6px;border-bottom:1px solid ${tooltipTheme.border};font-size:11.5px;font-weight:700;color:${this.isDarkTheme() ? "#ecfdf5" : "#064e3b"}">${title}</strong><div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;padding-top:7px">${rowsMarkup}</div></div>`;
        },

        showTooltip(event, seriesIndex, dataPointIndex) {
            const activity = this.chartData.series[seriesIndex]?.data[dataPointIndex]?.activity;
            if (!activity) {
                this.hideTooltip();

                return;
            }

            const tooltip = this.ensureTooltipElement();

            if (this.activeTooltipKey !== activity.dateLabel) {
                tooltip.innerHTML = this.buildTooltipMarkup(activity);
                this.activeTooltipKey = activity.dateLabel;
            }

            const targetRect = event?.target?.getBoundingClientRect?.();
            this.pointerX = Number.isFinite(event?.clientX)
                ? event.clientX
                : targetRect ? targetRect.left + (targetRect.width / 2) : 0;
            this.pointerY = Number.isFinite(event?.clientY)
                ? event.clientY
                : targetRect ? targetRect.top + (targetRect.height / 2) : 0;
            tooltip.setAttribute("aria-hidden", "false");
            tooltip.style.visibility = "visible";
            tooltip.style.opacity = "1";
            this.scheduleTooltipPosition();
        },

        scheduleTooltipPosition() {
            if (this.tooltipFrame !== null || !this.tooltipElement) return;

            this.tooltipFrame = window.requestAnimationFrame(() => {
                this.tooltipFrame = null;

                if (!this.tooltipElement || this.pointerX === null || this.pointerY === null) return;

                const bounds = this.tooltipElement.getBoundingClientRect();
                const margin = 12;
                const gap = 14;
                let left = this.pointerX + gap;
                let top = this.pointerY + gap;

                if (left + bounds.width > window.innerWidth - margin) {
                    left = this.pointerX - bounds.width - gap;
                }

                if (top + bounds.height > window.innerHeight - margin) {
                    top = this.pointerY - bounds.height - gap;
                }

                left = Math.max(margin, Math.min(window.innerWidth - bounds.width - margin, left));
                top = Math.max(margin, Math.min(window.innerHeight - bounds.height - margin, top));

                this.tooltipElement.style.transform = `translate3d(${Math.round(left)}px, ${Math.round(top)}px, 0)`;
            });
        },

        hideTooltip() {
            if (!this.tooltipElement) return;

            this.tooltipElement.style.opacity = "0";
            this.tooltipElement.style.visibility = "hidden";
            this.tooltipElement.setAttribute("aria-hidden", "true");
            this.activeTooltipKey = null;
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
            this.themeObserver?.disconnect();
            this.resizeObserver?.disconnect();
            if (this.tooltipFrame !== null) {
                window.cancelAnimationFrame(this.tooltipFrame);
                this.tooltipFrame = null;
            }
            if (this.scrollHandler) {
                window.removeEventListener("scroll", this.scrollHandler, { capture: true });
                this.scrollHandler = null;
            }
            this.tooltipElement?.remove();
            this.tooltipElement = null;
            this.chart?.destroy();
            this.chart = null;
        },
    }));
});
