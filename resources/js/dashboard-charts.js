const colors = ['#047857', '#d97706', '#10b981', '#0369a1', '#7c3aed', '#be123c'];
const number = new Intl.NumberFormat('id-ID');
const font = { family: 'Plus Jakarta Sans', size: 12 };
function renderDashboardCharts() {
    document.querySelectorAll('[data-dashboard-chart]').forEach((node) => {
        const revenue = node.dataset.dashboardChart === 'revenue';
        const id = revenue ? 'chartRevenue' : 'chartPpdb';
        const canvas = document.getElementById(id);
        const notice = document.getElementById(id + '-notice');
        if (!canvas || node.dataset.rendered) return;
        if (!window.Chart) {
            canvas.parentElement.hidden = true;
            if (notice) notice.textContent = 'Grafik belum dapat dimuat. Angka lengkap tetap tersedia pada tabel di bawah.';
            return;
        }
        try {
            const data = JSON.parse(node.dataset.chart);
            data.datasets = data.datasets.map((dataset, i) => ({
                ...dataset,
                backgroundColor: revenue ? '#04785718' : colors[i % colors.length],
                borderColor: colors[i % colors.length],
                borderWidth: 2, borderRadius: 6, tension: 0.25, fill: revenue,
                pointRadius: 3, pointStyle: ['circle', 'triangle', 'rect'][i % 3],
            }));
            if (window.Chart.getChart(canvas)) return;
            new window.Chart(canvas, {
                type: revenue ? 'line' : 'bar', data,
                options: {
                    responsive: true, maintainAspectRatio: false,
                    animation: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, padding: 20, usePointStyle: true, font } },
                        tooltip: { backgroundColor: '#065f46', padding: 12, cornerRadius: 8, titleFont: font, bodyFont: font, callbacks: { label: context => context.dataset.label + ': ' + (revenue ? 'Rp ' : '') + number.format(context.parsed.y) + (revenue ? '' : ' pendaftar') } },
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: revenue ? { font, callback: value => 'Rp ' + number.format(value) } : { font, precision: 0 } },
                        x: { grid: { display: false }, ticks: { font } },
                    },
                },
            });
            node.dataset.rendered = 'true';
        } catch {
            canvas.parentElement.hidden = true;
            if (notice) notice.textContent = 'Grafik belum dapat ditampilkan. Gunakan tabel angka di bawah.';
        }
    });
}
if (document.readyState === 'complete') renderDashboardCharts();
else window.addEventListener('load', renderDashboardCharts, { once: true });
