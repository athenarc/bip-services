const mainColor = (getComputedStyle(document.documentElement).getPropertyValue('--main-color') || '#00A644').trim();
const chartColor = mainColor || '#00A644';
const transparentChartColor = `${chartColor}${Math.round(255 * 0.5).toString(16).padStart(2, '0')}`;

Chart.defaults.borderColor = transparentChartColor;

/**
 * Render a Radar chart in the specified canvas container.
 *
 * @param {string} container_id DOM ID of the canvas element
 * @param {Array<number>} data Data points
 * @param {Array<string|Array<string>>} labels Chart labels
 * @returns {Chart|null} Chart instance or null if element not found
 */
function render_radar_chart(container_id, data, labels) {
    const canvas = document.getElementById(container_id);
    if (!(canvas instanceof HTMLCanvasElement)) {
        return null;
    }
    // Re-rendering into the same canvas (e.g. a modal opened again): replace the old chart.
    const existing = Chart.getChart(canvas);
    if (existing) {
        existing.destroy();
    }
    const ctx = canvas.getContext('2d');
    const myChart = new Chart(ctx, {
        type: 'radar',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                fill: true,
                backgroundColor: transparentChartColor,
                borderColor: chartColor,
                pointBackgroundColor: chartColor,
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: chartColor,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            // The shape grows out of the centre, one spoke after the other.
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : {
                duration: 900,
                easing: 'easeOutCubic',
                delay: (context) => (context.type === 'data' && context.mode === 'default' ? context.dataIndex * 60 : 0),
            },
            plugins: {
                legend: {
                    display: false,
                },
                datalabels: {
                    display: false,
                },
                tooltip: {
                    displayColors: false,
                },
            },
            scales: {
                r: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value) {
                            if (Number.isInteger(value)) {
                                return value;
                            }
                        },
                    },
                },
            },
        },
    });
    return myChart;
}

/**
 * Draw a radar chart each time its modal has opened (so the entry animation is seen,
 * and the chart gets the modal's real size), and remove it when the modal closes.
 * Safe to call again for the same modal (e.g. after the content is re-rendered).
 *
 * @param {string} modal_id DOM ID of the modal
 * @param {string} container_id DOM ID of the canvas element inside the modal
 * @param {Array<number>} data Data points
 * @param {Array<string|Array<string>>} labels Chart labels
 */
function render_radar_chart_in_modal(modal_id, container_id, data, labels) {
    const namespace = `.radarChart-${modal_id}`;
    const selector = `#${modal_id}`;
    let chart = null;

    $(document)
        .off(namespace)
        .on(`shown.bs.modal${namespace}`, selector, function () {
            const container = this.querySelector('.radar-container');
            if (container) {
                container.classList.remove('is-entering');
                void container.offsetWidth; // restart the CSS fade-in
                container.classList.add('is-entering');
            }
            chart = render_radar_chart(container_id, data, labels);
        })
        .on(`hidden.bs.modal${namespace}`, selector, () => {
            if (chart) {
                chart.destroy();
                chart = null;
            }
        });
}

/**
 * Render a Doughnut chart in the specified canvas container.
 *
 * @param {string} container_id DOM ID of the canvas element
 * @param {Array<number>} data Data points
 * @param {Array<string>} labels Chart labels
 * @param {Array<string>} [colors] Optional custom slice colors
 * @returns {Chart|null} Chart instance or null if element not found
 */
function render_doughnut_chart(container_id, data, labels, colors) {
    const defaultColors = ['#16a34a', '#ca8a04', '#2563eb', '#94a3b8', '#dc2626'];
    const canvas = document.getElementById(container_id);
    if (!(canvas instanceof HTMLCanvasElement)) {
        return null;
    }
    const ctx = canvas.getContext('2d');
    const myChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors || defaultColors.slice(0, data.length),
                borderWidth: 2,
                borderColor: '#ffffff',
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        boxWidth: 14,
                        padding: 12,
                        font: { size: 12 },
                    },
                },
                tooltip: {
                    displayColors: true,
                },
            },
            cutout: '55%',
        },
    });
    return myChart;
}
