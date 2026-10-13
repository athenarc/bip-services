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
