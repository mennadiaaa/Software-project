/**
 * Savouré Staff Dashboard - Database-backed Controller
 */

function capitalize(str) {
    return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
}

function formatHour(h) {
    h = Number(h) || 0;
    const p = n => String(n).padStart(2, '0');
    return `${p(h)}:00`;
}

async function renderDashboard() {
    const staffId = window.SAVOURE_STAFF_ID || '';
    let data = { reservations: [], tables: [], stats: {} };

    try {
        const res = await fetch('/Software-project/Backend/api/staff/dashboard.php', {
            credentials: 'same-origin'
        });
        if (res.ok) {
            data = await res.json();
        }
    } catch (e) {
        console.error('Failed to load staff dashboard data:', e);
    }

    const currentReservations = data.reservations || [];
    const currentTables = data.tables || [];

    // 1. Render Reservations Table
    const tbody = document.getElementById('reservations-tbody');
    if (tbody) {
        tbody.innerHTML = '';
        currentReservations.forEach(r => {
            const time = formatHour(r.start_hour);
            const guest = r.guest_name || r.ref_code || 'Guest';
            const party = r.guests || 1;
            const table = r.seating || 'TBD';
            const status = r.status === 'upcoming' ? 'confirmed' : (r.status || 'pending');
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="td-mono">${time}</td>
                <td class="td-name">${guest}</td>
                <td><i class="fa-solid fa-user-group" style="color:var(--beige);margin-right:5px;"></i>${party}</td>
                <td><strong style="color:var(--navy);">${table}</strong></td>
                <td><span class="badge badge-${status}">${capitalize(status)}</span></td>
                <td><a href="tables.php?staff=${encodeURIComponent(staffId)}" class="btn btn-ghost btn-sm">Seat</a></td>
            `;
            tbody.appendChild(tr);
        });
    }

    // 2. Render Floor Plan Tables
    const floorGrid = document.getElementById('floor-mini-grid');
    let freeCount = 0, reservedCount = 0, occupiedCount = 0;

    if (floorGrid) {
        floorGrid.innerHTML = '';
        currentTables.forEach((tbl) => {
            if (tbl.status === 'free') freeCount++;
            else if (tbl.status === 'reserved') reservedCount++;
            else if (tbl.status === 'occupied') occupiedCount++;

            const num = tbl.table_number ?? tbl.num;
            const card = document.createElement('div');
            card.className = `table-card ${tbl.status}`;
            card.title = `Table ${num} · ${capitalize(tbl.status)}`;
            card.innerHTML = `
                <div class="tc-num">${num}</div>
                <div class="tc-seats">${tbl.seats} seats</div>
            `;
            floorGrid.appendChild(card);
        });
    }

    // 3. Update Stat Numbers
    const resStatEl = document.getElementById('stat-reservations');
    const ordersStatEl = document.getElementById('stat-orders');
    const requestsStatEl = document.getElementById('stat-requests');

    if (resStatEl) resStatEl.textContent = currentReservations.length;
    if (ordersStatEl) ordersStatEl.textContent = data.stats?.pending ?? 0;
    if (requestsStatEl) requestsStatEl.textContent = 0;
    const totalEl = document.getElementById('stat-total-tables');
    if (totalEl) totalEl.textContent = currentTables.length;

    if (document.getElementById('count-free')) document.getElementById('count-free').textContent = freeCount;
    if (document.getElementById('count-reserved')) document.getElementById('count-reserved').textContent = reservedCount;
    if (document.getElementById('count-occupied')) document.getElementById('count-occupied').textContent = occupiedCount;
}

function tick() {
    const d = new Date(), p = n => String(n).padStart(2, '0');
    const clkEl = document.getElementById('clk');
    const dateEl = document.getElementById('clk-date');

    if (clkEl) clkEl.textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    if (dateEl) dateEl.textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
}

document.addEventListener('DOMContentLoaded', () => {
    renderDashboard();
    tick();
    setInterval(tick, 1000);
});
