const chartInstances = new Map();
let renderVersion = 0;

const renderDashboardCharts = async (force = false) => {
    const currentRenderVersion = ++renderVersion;
    const canvases = Array.from(document.querySelectorAll('canvas[data-administration-dashboard-chart]'));

    if (canvases.length === 0) {
        chartInstances.forEach((chart) => chart.destroy());
        chartInstances.clear();

        return;
    }

    if (!force && chartInstances.size === canvases.length && canvases.every((canvas) => chartInstances.has(canvas))) {
        return;
    }

    chartInstances.forEach((chart) => chart.destroy());
    chartInstances.clear();

    const { default: Chart } = await import('chart.js/auto');

    if (currentRenderVersion !== renderVersion) {
        return;
    }

    const panel = document.querySelector('.fi-body') ?? document.documentElement;
    const panelStyles = getComputedStyle(panel);
    const isDark = document.documentElement.classList.contains('dark');
    const textColor = panelStyles.getPropertyValue('--panel-subheading').trim() || (isDark ? '#cbd5e1' : '#475569');
    const barColor = panelStyles.getPropertyValue('--panel-sidebar-active-foreground').trim() || (isDark ? '#67e8f9' : '#087f99');
    const surfaceColor = panelStyles.getPropertyValue('--panel-surface').trim() || (isDark ? '#0f172a' : '#ffffff');
    const gridColor = isDark ? 'rgba(148, 163, 184, 0.2)' : 'rgba(15, 23, 42, 0.12)';
    const numberFormat = new Intl.NumberFormat('es-PE');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const valueLabelsPlugin = {
        id: 'administrationDashboardValueLabels',
        afterDatasetsDraw(chart) {
            const dataset = chart.data.datasets[0];
            const bars = chart.getDatasetMeta(0).data;
            const context = chart.ctx;

            context.save();
            context.fillStyle = textColor;
            context.font = '600 11px "Plus Jakarta Sans", ui-sans-serif, sans-serif';
            context.textAlign = 'left';
            context.textBaseline = 'middle';

            bars.forEach((bar, index) => {
                const value = Number(dataset.data[index]);
                const label = numberFormat.format(value);

                context.fillText(label, bar.x + 8, bar.y);
            });

            context.restore();
        },
    };

    canvases.forEach((canvas) => {
        const labels = JSON.parse(canvas.dataset.chartLabels || 'null');
        const values = JSON.parse(canvas.dataset.chartValues || 'null');

        if (
            !Array.isArray(labels)
            || !Array.isArray(values)
            || labels.length === 0
            || labels.length !== values.length
            || !labels.every((label) => typeof label === 'string')
            || !values.every((value) => Number.isFinite(value))
        ) {
            throw new Error('Los datos del gráfico del dashboard no tienen un formato válido.');
        }

        const chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Total de registros',
                    data: values,
                    backgroundColor: barColor,
                    borderRadius: 4,
                    maxBarThickness: 26,
                }],
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        right: 20,
                    },
                },
                animation: reducedMotion ? false : {
                    duration: 350,
                    easing: 'easeOutQuart',
                },
                interaction: {
                    mode: 'nearest',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        align: 'start',
                        labels: {
                            color: textColor,
                            usePointStyle: true,
                            pointStyle: 'rectRounded',
                            boxWidth: 9,
                            boxHeight: 9,
                            padding: 16,
                        },
                    },
                    tooltip: {
                        backgroundColor: surfaceColor,
                        borderColor: gridColor,
                        borderWidth: 1,
                        titleColor: textColor,
                        bodyColor: textColor,
                        callbacks: {
                            label(context) {
                                const value = context.parsed.x;

                                return `${numberFormat.format(value)} ${value === 1 ? 'registro' : 'registros'}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grace: '30%',
                        grid: {
                            color: gridColor,
                            drawBorder: false,
                        },
                        ticks: {
                            color: textColor,
                            precision: 0,
                            callback(value) {
                                return numberFormat.format(Number(value));
                            },
                        },
                        title: {
                            display: true,
                            text: 'Registros',
                            color: textColor,
                        },
                    },
                    y: {
                        grid: {
                            display: false,
                            drawBorder: false,
                        },
                        ticks: {
                            color: textColor,
                            autoSkip: false,
                        },
                    },
                },
            },
            plugins: [valueLabelsPlugin],
        });

        chartInstances.set(canvas, chart);
    });
};

document.addEventListener('livewire:navigated', () => {
    void renderDashboardCharts();
});

const themeObserver = new MutationObserver(() => {
    void renderDashboardCharts(true);
});

themeObserver.observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['class'],
});

void renderDashboardCharts();
