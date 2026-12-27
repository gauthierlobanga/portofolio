const numberFormatter = new Intl.NumberFormat("fr-FR", {
    maximumFractionDigits: 1,
    notation: "compact",
});
const percentFormatter = new Intl.NumberFormat("fr-FR", {
    maximumFractionDigits: 0,
});

function chartTextColor(chart) {
    const widget = chart.canvas.closest(".fi-wi-chart");

    return widget ? getComputedStyle(widget).color : "#334155";
}

function formatValue(value, suffix = "") {
    const numericValue = Number(value);

    if (!Number.isFinite(numericValue)) {
        return "";
    }

    return `${numberFormatter.format(numericValue)}${suffix}`;
}

function drawOutlinedLabel(context, label, x, y, color = "#ffffff") {
    context.lineWidth = 2.5;
    context.lineJoin = "round";
    context.strokeStyle = "rgb(7 18 13 / 48%)";
    context.strokeText(label, x, y);
    context.fillStyle = color;
    context.fillText(label, x, y);
}

function drawBarLabels(chart, context) {
    const chartArea = chart.chartArea;
    const isHorizontal = chart.options.indexAxis === "y";

    chart.data.datasets.forEach((dataset, datasetIndex) => {
        if (!chart.isDatasetVisible(datasetIndex)) {
            return;
        }

        const values = dataset.data.map((value) => Number(value) || 0);
        const total = values.reduce((sum, value) => sum + Math.abs(value), 0);
        const meta = chart.getDatasetMeta(datasetIndex);

        if (total === 0) {
            return;
        }

        meta.data.forEach((bar, dataIndex) => {
            const value = values[dataIndex] ?? 0;
            const percent = total > 0 ? Math.round((Math.abs(value) / total) * 100) : 0;
            const valueLabel = formatValue(value, dataset.valueSuffix ?? "");
            const labels = [valueLabel];

            if (dataset.showPercentageLabels === true) {
                labels.push(`${percentFormatter.format(percent)}%`);
            }

            const lineHeight = 11;
            const labelHeight = labels.length * lineHeight;
            const { x, y, base } = bar.getProps(["x", "y", "base"], true);

            context.textAlign = isHorizontal ? "left" : "center";
            context.textBaseline = "middle";

            if (isHorizontal) {
                const barEnd = Math.max(x, base);
                const barStart = Math.min(x, base);
                const outsideX = barEnd + 7;
                const labelWidth = Math.max(...labels.map((label) => context.measureText(label).width));

                if (outsideX + labelWidth <= chartArea.right - 2) {
                    context.fillStyle = chartTextColor(chart);
                    labels.forEach((label, index) => context.fillText(label, outsideX, y + (index * lineHeight)));

                    return;
                }

                context.textAlign = "right";
                labels.forEach((label, index) => drawOutlinedLabel(context, label, barStart - 6, y + (index * lineHeight)));

                return;
            }

            const barTop = Math.min(y, base);
            const barHeight = Math.abs(base - y);
            const canFitInside = barHeight >= labelHeight + 4;

            if (canFitInside) {
                labels.forEach((label, index) => drawOutlinedLabel(context, label, x, barTop + 9 + (index * lineHeight)));

                return;
            }

            const outsideTop = barTop - labelHeight - 2;

            if (outsideTop >= chartArea.top - 12) {
                context.fillStyle = chartTextColor(chart);
                labels.forEach((label, index) => context.fillText(label, x, outsideTop + 7 + (index * lineHeight)));

                return;
            }

            context.textAlign = "center";
            context.fillStyle = chartTextColor(chart);
            labels.forEach((label, index) => context.fillText(label, x, chartArea.top - labelHeight + 8 + (index * lineHeight)));
        });
    });
}

function drawArcLabels(chart, context) {
    chart.data.datasets.forEach((dataset, datasetIndex) => {
        if (!chart.isDatasetVisible(datasetIndex)) {
            return;
        }

        const values = dataset.data.map((value) => Number(value) || 0);
        const total = values.reduce((sum, value) => sum + Math.max(0, value), 0);

        if (total <= 0) {
            return;
        }

        const arcs = chart.getDatasetMeta(datasetIndex).data;

        arcs.forEach((arc, dataIndex) => {
            const value = Math.max(0, values[dataIndex] ?? 0);
            const percent = Math.round((value / total) * 100);
            const valueLabel = formatValue(value);
            const percentLabel = `${percentFormatter.format(percent)}%`;
            const arcProps = arc.getProps(["x", "y", "startAngle", "endAngle", "innerRadius", "outerRadius"], true);
            const arcLength = Math.abs(arcProps.endAngle - arcProps.startAngle)
                * ((arcProps.innerRadius + arcProps.outerRadius) / 2);
            const widestLabel = Math.max(context.measureText(valueLabel).width, context.measureText(percentLabel).width);

            if (value === 0 || arcLength < widestLabel + 9) {
                return;
            }

            const angle = (arcProps.startAngle + arcProps.endAngle) / 2;
            const radius = arcProps.innerRadius + ((arcProps.outerRadius - arcProps.innerRadius) / 2);
            const labelX = arcProps.x + (Math.cos(angle) * radius);
            const labelY = arcProps.y + (Math.sin(angle) * radius);

            context.textAlign = "center";
            context.textBaseline = "middle";
            drawOutlinedLabel(context, valueLabel, labelX, labelY - 5);
            drawOutlinedLabel(context, percentLabel, labelX, labelY + 6);
        });
    });
}

function drawDoughnutTotal(chart, context) {
    const values = chart.data.datasets
        .flatMap((dataset, datasetIndex) => chart.isDatasetVisible(datasetIndex)
            ? dataset.data.map((value) => Number(value) || 0)
            : []);
    const total = values.reduce((sum, value) => sum + Math.max(0, value), 0);

    if (total <= 0) {
        return;
    }

    const firstArc = chart.getDatasetMeta(0).data[0];

    if (!firstArc) {
        return;
    }

    const { x, y } = firstArc.getProps(["x", "y"], true);

    context.textAlign = "center";
    context.textBaseline = "middle";
    context.fillStyle = chartTextColor(chart);
    context.font = '700 18px "Albert Sans", ui-sans-serif, system-ui, sans-serif';
    context.fillText(formatValue(total), x, y - 5);
    context.fillStyle = "#87988e";
    context.font = '600 9px "Albert Sans", ui-sans-serif, system-ui, sans-serif';
    context.fillText("TOTAL", x, y + 12);
}

function drawRadarLabels(chart, context) {
    chart.data.datasets.forEach((dataset, datasetIndex) => {
        if (!chart.isDatasetVisible(datasetIndex) || dataset.showValueLabels !== true) {
            return;
        }

        chart.getDatasetMeta(datasetIndex).data.forEach((point, dataIndex) => {
            const value = Number(dataset.data[dataIndex]) || 0;
            const { x, y } = point.getProps(["x", "y"], true);

            context.textAlign = "center";
            context.textBaseline = "bottom";
            context.fillStyle = chartTextColor(chart);
            context.fillText(`${percentFormatter.format(value)}%`, x, y - 5 - (datasetIndex * 9));
        });
    });
}

function drawLineEndLabels(chart, context) {
    chart.data.datasets.forEach((dataset, datasetIndex) => {
        if (!chart.isDatasetVisible(datasetIndex) || dataset.showEndValueLabel !== true) {
            return;
        }

        const points = chart.getDatasetMeta(datasetIndex).data;
        const lastPointIndex = points.length - 1;
        const lastPoint = points[lastPointIndex];
        const rawValue = dataset.data[lastPointIndex];

        if (!lastPoint || rawValue === null || rawValue === undefined) {
            return;
        }

        const { x, y } = lastPoint.getProps(["x", "y"], true);
        const label = formatValue(rawValue, dataset.valueSuffix ?? "");

        context.textAlign = x > chart.chartArea.right - 42 ? "right" : "left";
        context.textBaseline = "middle";
        context.fillStyle = chartTextColor(chart);
        context.font = '600 10px "Albert Sans", ui-sans-serif, system-ui, sans-serif';
        context.fillText(label, x > chart.chartArea.right - 42 ? x - 7 : x + 7, y - (datasetIndex * 12));
    });
}

const gauDevChartLabelsPlugin = {
    id: "gaudev-admin-chart-labels",

    afterDatasetsDraw(chart) {
        const { ctx } = chart;

        ctx.save();

        if (chart.config.type === "bar") {
            ctx.font = '600 10px "Albert Sans", ui-sans-serif, system-ui, sans-serif';
            drawBarLabels(chart, ctx);
        }

        if (["pie", "doughnut", "polarArea"].includes(chart.config.type)) {
            ctx.font = '600 10px "Albert Sans", ui-sans-serif, system-ui, sans-serif';
            drawArcLabels(chart, ctx);
        }

        if (chart.config.type === "doughnut") {
            drawDoughnutTotal(chart, ctx);
        }

        if (chart.config.type === "radar") {
            ctx.font = '600 10px "Albert Sans", ui-sans-serif, system-ui, sans-serif';
            drawRadarLabels(chart, ctx);
        }

        if (chart.config.type === "line") {
            drawLineEndLabels(chart, ctx);
        }

        ctx.restore();
    },
};

window.filamentChartJsPlugins ??= [];

if (!window.filamentChartJsPlugins.some((plugin) => plugin.id === gauDevChartLabelsPlugin.id)) {
    window.filamentChartJsPlugins.push(gauDevChartLabelsPlugin);
}
