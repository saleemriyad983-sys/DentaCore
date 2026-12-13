/**
 * DENTAL PRO - Dashboard Charts (Chart.js)
 */

document.addEventListener('DOMContentLoaded', function () {
    const revCanvas = document.getElementById('monthlyRevenueChart');
    const srvCanvas = document.getElementById('topServicesChart');

    let revChart = null;
    let srvChart = null;

    function getChartColors() {
        const isDark = (document.documentElement.getAttribute('data-theme') || 'dark') === 'dark';
        return {
            text: isDark ? '#cbd5e1' : '#334155',
            grid: isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.08)',
            primary: isDark ? '#38bdf8' : '#0284c7',
            primaryFill: isDark ? 'rgba(56, 189, 248, 0.2)' : 'rgba(2, 132, 199, 0.15)'
        };
    }

    function renderCharts() {
        if (typeof Chart === 'undefined') return;
        const colors = getChartColors();

        if (revCanvas && window.DENTAL_DASHBOARD_DATA) {
            const revLabels = window.DENTAL_DASHBOARD_DATA.revenueLabels || [];
            const revValues = window.DENTAL_DASHBOARD_DATA.revenueValues || [];

            if (revChart) revChart.destroy();
            revChart = new Chart(revCanvas, {
                type: 'line',
                data: {
                    labels: revLabels.length ? revLabels : ['لا توجد بيانات بعد'],
                    datasets: [{
                        label: 'الإيرادات (₪)',
                        data: revValues.length ? revValues : [0],
                        borderColor: colors.primary,
                        backgroundColor: colors.primaryFill,
                        borderWidth: 3,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 5,
                        pointBackgroundColor: colors.primary
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: colors.text }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: colors.text },
                            grid: { color: colors.grid }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: colors.text },
                            grid: { color: colors.grid }
                        }
                    }
                }
            });
        }

        if (srvCanvas && window.DENTAL_DASHBOARD_DATA) {
            const srvLabels = window.DENTAL_DASHBOARD_DATA.serviceLabels || [];
            const srvValues = window.DENTAL_DASHBOARD_DATA.serviceValues || [];

            if (srvChart) srvChart.destroy();
            srvChart = new Chart(srvCanvas, {
                type: 'doughnut',
                data: {
                    labels: srvLabels.length ? srvLabels : ['لا توجد خدمات مسجلة'],
                    datasets: [{
                        data: srvValues.length ? srvValues : [1],
                        backgroundColor: srvLabels.length
                            ? ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ef4444']
                            : ['#64748b'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: colors.text, padding: 15 }
                        }
                    }
                }
            });
        }
    }

    renderCharts();
    window.addEventListener('dentalThemeChanged', renderCharts);
});
