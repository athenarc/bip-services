function render_bar_plot(container_id, keys, values, labelText, yAxisLabel, xAxisLabel) {
    const el = document.getElementById(container_id);
    if (!el) {
        return null;
    }

    // Avoid "canvas already in use" after modal content swaps
    if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
        const existing = Chart.getChart(el);
        if (existing) {
            existing.destroy();
        }
    }

    let chartColor = (getComputedStyle(document.documentElement).getPropertyValue('--main-color') || '#439d44').trim();
    if (!/^#[0-9a-fA-F]{6}$/.test(chartColor)) {
        chartColor = '#439d44';
    }
    const transparentChartColor = `${chartColor}80`;

    if (el.parentElement) {
        // maintainAspectRatio:false needs a real pixel height; height:100% collapses in modals.
        const parentHeight = (el.parentElement.style.height || '').trim();
        if (!parentHeight || parentHeight === '100%' || parentHeight === 'auto') {
            el.parentElement.style.height = '400px';
        }
        el.parentElement.style.width = '100%';
    }

    const ctx = el.getContext('2d');
    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: keys,
            datasets: [{
                label: labelText,
                data: values,
                backgroundColor: transparentChartColor,
                borderColor: chartColor,
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: !!yAxisLabel,
                        text: yAxisLabel || '',
                        font: {
                            size: 14,
                            weight: 'bold',
                        },
                    },
                },
                x: {
                    title: {
                        display: !!xAxisLabel,
                        text: xAxisLabel || '',
                        font: {
                            size: 14,
                            weight: 'bold',
                        },
                    },
                },
            },
            plugins: {
                legend: {
                    display: false,
                    position: 'bottom',
                },
                title: {
                    display: false,
                },
            },
        },
    });

    requestAnimationFrame(() => {
        chart.resize();
        chart.update('none');
    });

    return chart;
}

/**
 * Horizontal bar chart used by the annotation facet modal.
 * Optional onBarClick(index, label, value); optional highlightOnHover.
 */
function render_horizontal_bar_plot(container_id, keys, values, labelText, options) {
    options = options || {};
    const chartColor = (getComputedStyle(document.documentElement).getPropertyValue('--main-color') || '#278f89').trim();
    const toAlpha = (hex, alpha) => {
        const m = String(hex).trim().match(/^#([0-9a-fA-F]{6})$/);
        if (!m) {
            return hex;
        }
        const a = Math.round(alpha * 255).toString(16).padStart(2, '0');
        return `#${m[1]}${a}`;
    };
    const baseFill = toAlpha(chartColor, 0.5);
    const highlightFill = chartColor;
    const fadedFill = toAlpha(chartColor, 0.16);
    const el = document.getElementById(container_id);
    if (!el) {
        return null;
    }
    if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
        const existing = Chart.getChart(el);
        if (existing) {
            existing.destroy();
        }
    }
    if (el.parentElement) {
        const rowCount = Math.max((keys || []).length, 1);
        el.parentElement.style.height = `${Math.max(220, rowCount * 40 + 56)}px`;
        el.parentElement.style.width = '100%';
    }

    const baseBackground = (keys || []).map(() => baseFill);
    const baseBorders = (keys || []).map(() => chartColor);
    const ctx = el.getContext('2d');

    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: keys,
            datasets: [{
                label: labelText || 'Count',
                data: values,
                backgroundColor: baseBackground.slice(),
                borderColor: baseBorders.slice(),
                borderWidth: 1,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            onClick: function (evt, elements) {
                if (!options.onBarClick || !elements || !elements.length) {
                    return;
                }
                const idx = elements[0].index;
                options.onBarClick(idx, keys[idx], values[idx]);
            },
            onHover: function (evt, elements) {
                const target = evt.native && evt.native.target;
                if (target) {
                    target.style.cursor = elements.length ? 'pointer' : 'default';
                }
                if (!options.highlightOnHover) {
                    return;
                }
                const dataset = chart.data.datasets[0];
                const hoverIdx = elements.length ? elements[0].index : -1;
                if (chart.$hoverIdx === hoverIdx) {
                    return;
                }
                chart.$hoverIdx = hoverIdx;
                if (hoverIdx < 0) {
                    dataset.backgroundColor = baseBackground.slice();
                    dataset.borderColor = baseBorders.slice();
                } else {
                    dataset.backgroundColor = keys.map((_, i) => (i === hoverIdx ? highlightFill : fadedFill));
                    dataset.borderColor = keys.map((_, i) => (i === hoverIdx ? chartColor : fadedFill));
                }
                chart.update('none');
            },
            scales: {
                x: {
                    beginAtZero: true,
                    title: {
                        display: !!options.xAxisLabel,
                        text: options.xAxisLabel || '',
                        font: { size: 13, weight: 'bold' },
                    },
                },
                y: {
                    title: { display: false },
                },
            },
            plugins: {
                legend: { display: false },
                title: { display: false },
            },
        },
    });

    return chart;
}
