const palette = ['#D9343A', '#0B0B0F', '#F59E0B', '#0EA5E9', '#10B981', '#8B5CF6', '#78716C', '#EC4899'];

const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const number = new Intl.NumberFormat('id-ID');

function formatter(format, short) {
    if (format === 'currency') {
        return (value) => (short ? 'Rp ' + compact.format(value) : currency.format(value));
    }

    if (format === 'percent') {
        return (value) => number.format(value) + '%';
    }

    return (value) => number.format(value);
}

function buildConfig(spec) {
    const format = formatter(spec.format, false);
    const tick = formatter(spec.format, true);
    const isCircular = spec.type === 'doughnut' || spec.type === 'pie';

    const datasets = spec.datasets.map((dataset, index) => {
        const color = palette[index % palette.length];

        return {
            label: dataset.label,
            data: dataset.data,
            backgroundColor: isCircular ? spec.labels.map((_, position) => palette[position % palette.length]) : color,
            borderColor: spec.type === 'line' ? color : undefined,
            borderRadius: spec.type === 'bar' ? 6 : 0,
            tension: 0.3,
            fill: false,
            maxBarThickness: 48,
        };
    });

    return {
        type: spec.type,
        data: { labels: spec.labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: spec.horizontal ? 'y' : 'x',
            plugins: {
                legend: { display: isCircular || datasets.length > 1, position: 'bottom' },
                tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${format(context.parsed[spec.horizontal ? 'x' : 'y'] ?? context.parsed)}` } },
            },
            scales: isCircular ? {} : {
                x: { grid: { display: false }, ticks: spec.horizontal ? { callback: (value) => tick(value) } : {} },
                y: { beginAtZero: true, ticks: spec.horizontal ? {} : { callback: (value) => tick(value), precision: 0 } },
            },
        },
    };
}

function initCharts() {
    if (typeof window.Chart === 'undefined') {
        return;
    }

    window.Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    window.Chart.defaults.color = '#57534E';

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        try {
            new window.Chart(canvas, buildConfig(JSON.parse(canvas.dataset.chart)));
        } catch (error) {
            canvas.closest('[data-chart-wrapper]')?.setAttribute('data-chart-failed', 'true');
        }
    });
}

initCharts();
