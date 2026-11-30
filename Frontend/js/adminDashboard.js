function tickClock() {
    const clk = document.getElementById('clk');
    const clkDate = document.getElementById('clk-date');
    if (clk && clkDate) {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        clk.textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
        clkDate.textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
    }
}

async function loadDashboardMetrics() {
    try {
        const res = await fetch('/Software-project/Backend/api/admin/stats.php', {
            credentials: 'same-origin'
        });
        if (!res.ok) return;
        const data = await res.json();

        const totalUsersEl = document.getElementById('dash-total-users');
        const staffCountEl = document.getElementById('dash-staff-count');
        const restCountEl  = document.getElementById('dash-total-rests');

        if (totalUsersEl) totalUsersEl.textContent = data.total_users ?? 0;
        if (staffCountEl) staffCountEl.textContent = data.staff_count ?? 0;
        if (restCountEl)  restCountEl.textContent  = data.total_restaurants ?? 0;
    } catch (e) {
        console.error('Failed to load dashboard metrics', e);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    setInterval(tickClock, 1000);
    tickClock();
    loadDashboardMetrics();
});
