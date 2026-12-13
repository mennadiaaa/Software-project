/**
 * Savouré Staff Dashboard — draws the data that the sidebar script loads.
 */
const esc = s => String(s ?? '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
const capitalize = s => s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
const hour = h => `${String(h).padStart(2, '0')}:00`;
const dateLabel = iso => {
    const [y, m, d] = String(iso).split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
};
const setText = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
};

document.addEventListener('savoure:data', ({ detail: data }) => {
    const { reservations, tables, counts } = data;

    const tbody = document.getElementById('reservations-tbody');
    if (tbody) {
        tbody.innerHTML = reservations.map(r => `
            <tr>
                <td>${r.is_today ? '<strong>Today</strong>' : esc(dateLabel(r.date))}</td>
                <td class="td-mono">${hour(r.start_hour)}–${hour(r.end_hour)}</td>
                <td class="td-name">${esc(r.guest_name || r.ref_code)}</td>
                <td><i class="fa-solid fa-user-group" style="color:var(--beige);margin-right:5px;"></i>${Number(r.guests)}</td>
                <td><strong style="color:var(--navy);">${esc(r.seating || '—')}</strong></td>
                <td><span class="badge badge-${({ upcoming: 'confirmed', pending: 'pending' })[r.status] || 'served'}">${capitalize(esc(r.status))}</span></td>
                <td><a href="tables.php" class="btn btn-ghost btn-sm">Seat</a></td>
            </tr>`).join('')
            || '<tr><td colspan="7" class="td-muted" style="text-align:center;padding:24px;">No reservations for today.</td></tr>';
    }

    const grid = document.getElementById('floor-mini-grid');
    if (grid) {
        grid.innerHTML = tables.map(t => `
            <a href="tables.php" class="table-card ${esc(t.status)}" title="Table ${Number(t.table_number)} · ${capitalize(esc(t.status))}">
                <div class="tc-num">${Number(t.table_number)}</div>
                <div class="tc-seats">${Number(t.seats)} seats</div>
                ${t.guest_name ? `<div class="tc-guest">${esc(t.guest_name)}</div>` : ''}
            </a>`).join('');
    }

    setText('stat-reservations', reservations.filter(r => r.is_today).length);
    setText('stat-orders', counts.orders);
    setText('stat-requests', counts.requests);
    setText('stat-total-tables', tables.length);
    ['free', 'reserved', 'occupied'].forEach(s =>
        setText(`count-${s}`, tables.filter(t => t.status === s).length));
});

(function tick() {
    const d = new Date(), p = n => String(n).padStart(2, '0');
    setText('clk', `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`);
    setText('clk-date', d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' }));
    setTimeout(tick, 1000);
})();