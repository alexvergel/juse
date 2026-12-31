const CHART_ATTR = 'data-exchange-rate-chart';
let chartInstance = null;
let renderVersion = 0;

const renderChart = async (force = false) => {
    const currentVersion = ++renderVersion;
    const canvas = document.querySelector(`canvas[${CHART_ATTR}]`);

    if (!canvas) {
        chartInstance?.destroy();
        chartInstance = null;
        return;
    }

    if (!force && chartInstance && chartInstance.canvas === canvas) {
        return;
    }

    chartInstance?.destroy();
    chartInstance = null;

    const rawLabels = canvas.dataset.chartLabels;
    const rawValues = canvas.dataset.chartValues;
    const rawAuthors = canvas.dataset.chartAuthors;

    if (!rawLabels || !rawValues) return;

    const labels  = JSON.parse(rawLabels);
    const values  = JSON.parse(rawValues);
    const authors = JSON.parse(rawAuthors || '[]');

    if (!Array.isArray(labels) || !Array.isArray(values) || labels.length === 0) return;

    const { default: Chart } = await import('chart.js/auto');
    if (currentVersion !== renderVersion) return;

    const panel      = document.querySelector('.fi-body') ?? document.documentElement;
    const styles     = getComputedStyle(panel);
    const isDark     = document.documentElement.classList.contains('dark');
    const accent     = styles.getPropertyValue('--panel-accent').trim()
                       || (isDark ? '#69e3f9' : '#00657d');
    const accentSoft = styles.getPropertyValue('--panel-soft').trim()
                       || (isDark ? '#163f52' : '#d6eff5');
    const textColor  = styles.getPropertyValue('--panel-subheading').trim()
                       || (isDark ? '#b1c2d7' : '#4c6279');
    const headColor  = styles.getPropertyValue('--panel-heading').trim()
                       || (isDark ? '#eff5fc' : '#14263b');
    const surface    = styles.getPropertyValue('--panel-surface').trim()
                       || (isDark ? '#152337' : '#f9fbfd');
    const border     = styles.getPropertyValue('--panel-surface-border').trim()
                       || (isDark ? '#344962' : '#cdd8e4');
    const gridColor  = isDark ? 'rgba(148,163,184,0.1)' : 'rgba(20,38,59,0.07)';
    const reduced    = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Gradient fill under the line
    const ctx = canvas.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, canvas.offsetHeight || 160);
    gradient.addColorStop(0, accent + '28');
    gradient.addColorStop(1, accent + '00');

    const numFmt = new Intl.NumberFormat('es-PE', { minimumFractionDigits: 3, maximumFractionDigits: 6 });

    chartInstance = new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Tipo de cambio (S/ por USD)',
                data: values,
                borderColor: accent,
                backgroundColor: gradient,
                borderWidth: 2,
                pointRadius: values.length <= 20 ? 4 : 2,
                pointHoverRadius: 6,
                pointBackgroundColor: accent,
                pointBorderColor: surface,
                pointBorderWidth: 2,
                fill: true,
                tension: 0.3,
            }],
        },
        options: {
            maintainAspectRatio: false,
            animation: reduced ? false : { duration: 400, easing: 'easeOutQuart' },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: surface,
                    borderColor: border,
                    borderWidth: 1,
                    titleColor: headColor,
                    bodyColor: textColor,
                    padding: 10,
                    callbacks: {
                        title: (items) => items[0]?.label ?? '',
                        label: (item) => {
                            const val = `S/ ${numFmt.format(Number(item.parsed.y))}`;
                            const author = authors[item.dataIndex];
                            return author ? `${val}  ·  ${author}` : val;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: textColor,
                        maxTicksLimit: 8,
                        maxRotation: 0,
                    },
                    border: { display: false },
                },
                y: {
                    position: 'right',
                    grid: { color: gridColor, drawBorder: false },
                    ticks: {
                        color: textColor,
                        callback: (v) => numFmt.format(Number(v)),
                    },
                    border: { display: false },
                },
            },
        },
    });
};

document.addEventListener('livewire:navigated', () => { void renderChart(); });
document.addEventListener('livewire:updated',   () => { void renderChart(); });

new MutationObserver(() => { void renderChart(true); }).observe(
    document.documentElement,
    { attributes: true, attributeFilter: ['class'] },
);

void renderChart();
