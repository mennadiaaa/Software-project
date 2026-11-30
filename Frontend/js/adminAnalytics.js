/**
 * Savouré Admin Analytics (Database-backed)
 */

const COLORS = {
    navy: '#1b2a4a',
    gold: '#a8843e',
    goldSoft: 'rgba(168, 132, 62, 0.15)',
    cream: '#d9c9a3',
    grid: 'rgba(0, 0, 0, 0.06)',
    text: '#555'
};
const REST_COLORS = [COLORS.navy, COLORS.gold, '#6b7fa8', '#c9a45c', '#3d5a80', '#8e6e30'];

function tickClock() {
    const clk = document.getElementById('clk');
    const clkDate = document.getElementById('clk-date');
    if (clk && clkDate) {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        clk.textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
        clkDate.textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
    }
}

function formatNumber(n) {
    return Math.round(n).toLocaleString('en-US');
}

function baseScales(yTitle, yFormatter) {
    return {
        x: {
            grid: { display: false },
            ticks: { color: COLORS.text, maxRotation: 0, autoSkipPadding: 14, font: { size: 11 } }
        },
        y: {
            beginAtZero: true,
            grid: { color: COLORS.grid },
            border: { display: false },
            title: { display: !!yTitle, text: yTitle, color: COLORS.text, font: { size: 11 } },
            ticks: { color: COLORS.text, font: { size: 11 }, callback: yFormatter }
        }
    };
}

function renderOrdersChart(labels, dailyTotals) {
    new Chart(document.getElementById('orders-chart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Orders',
                data: dailyTotals,
                borderColor: COLORS.navy,
                backgroundColor: COLORS.goldSoft,
                fill: true,
                tension: 0.35,
                borderWidth: 2.5,
                pointRadius: 0,
                pointHoverRadius: 5,
                pointHoverBackgroundColor: COLORS.gold
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.y} orders` } }
            },
            scales: baseScales('Orders per day')
        }
    });
}

function renderUsersChart(counts) {
    const total = (counts.staff || 0) + (counts.customer || 0);

    new Chart(document.getElementById('users-chart'), {
        type: 'doughnut',
        data: {
            labels: ['Staff', 'Customers'],
            datasets: [{
                data: [counts.staff || 0, counts.customer || 0],
                backgroundColor: [COLORS.navy, COLORS.gold],
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => {
                            const pct = total ? Math.round((ctx.parsed / total) * 100) : 0;
                            return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });

    const summary = document.getElementById('role-summary');
    if (summary) {
        summary.innerHTML =
            `<span><i class="role-dot" style="background:${COLORS.navy}"></i>Staff: <strong>${counts.staff || 0}</strong></span>` +
            `<span><i class="role-dot" style="background:${COLORS.gold}"></i>Customers: <strong>${counts.customer || 0}</strong></span>`;
    }
}

function renderRevenueChart(names, revenue) {
    new Chart(document.getElementById('revenue-chart'), {
        type: 'bar',
        data: {
            labels: names,
            datasets: [{
                label: 'Revenue (EGP)',
                data: revenue,
                backgroundColor: names.map((_, i) => REST_COLORS[i % REST_COLORS.length]),
                borderRadius: 8,
                maxBarThickness: 90
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${formatNumber(ctx.parsed.y)} EGP` } }
            },
            scales: baseScales('Revenue (EGP)', v => (v >= 1000 ? v / 1000 + 'k' : v))
        }
    });
}

function renderSummary(data) {
    const counts = data.user_counts || { staff: 0, customer: 0 };
    const dailyTotals = data.orders_30days || [];
    const revenue = data.revenue_data || [];
    const names = data.restaurant_names || [];

    const totalOrders = dailyTotals.reduce((a, b) => a + b, 0);
    const totalRevenue = revenue.reduce((a, b) => a + b, 0);
    const maxRev = revenue.length ? Math.max(...revenue) : 0;
    const topIndex = maxRev > 0 ? revenue.indexOf(maxRev) : 0;

    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    set('an-active-users', (counts.staff || 0) + (counts.customer || 0));
    set('an-total-orders', formatNumber(totalOrders));
    set('an-total-revenue', formatNumber(totalRevenue));
    set('an-top-rest', names[topIndex] || '-');
}

document.addEventListener('DOMContentLoaded', async () => {
    setInterval(tickClock, 1000);
    tickClock();

    if (typeof Chart === 'undefined') {
        console.error('Chart.js failed to load.');
        return;
    }

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

    try {
        const res = await fetch('/Software-project/Backend/api/admin/analytics.php', {
            credentials: 'same-origin'
        });
        if (!res.ok) throw new Error('Failed to load analytics');
        const data = await res.json();

        renderSummary(data);
        renderOrdersChart(data.labels || [], data.orders_30days || []);
        renderUsersChart(data.user_counts || { staff: 0, customer: 0 });
        renderRevenueChart(data.restaurant_names || [], data.revenue_data || []);
    } catch (e) {
        console.error('Analytics load error:', e);
    }
});
