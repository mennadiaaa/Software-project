/**
 * Savouré Staff — Orders board (database-backed)
 * Dine-in pending -> Incoming, pickup pending -> Pre-Orders, preparing/ready -> Active.
 */
const ORDERS_API = '/Software-project/Backend/api/orders/';
const servedOrders = new Map(); // served this visit, shown until archived
let openOrders = [];

function escapeH(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

const money = n => `${Number(n).toLocaleString()} EGP`;
const icon = name => `<i class="fa-solid ${name}" style="font-size:.6rem;"></i>`;
const emptyPanel = text => `<div class="empty-panel" style="grid-column:1/-1;"><i class="fa-solid fa-check-double"></i><p style="font-family:var(--serif);font-style:italic;">${text}</p></div>`;
const orderTime = o => String(o.created_at).slice(11, 16);
const place = o => o.type === 'pickup'
    ? `Pickup ${escapeH(o.pickup_time || '—')} · ${escapeH(o.customer_name || 'Guest')}`
    : (o.table_number ? `Table ${escapeH(o.table_number)}` : `Dine-In · ${escapeH(o.customer_name || 'Guest')}`);

const itemRows = o => o.items.map(it => `
    <div class="order-item"><span class="item-qty">${Number(it.qty)}</span><span>${escapeH(it.name)}</span><span class="item-price">${money(it.price * it.qty)}</span></div>`).join('');

const creditNote = o => Number(o.discount) > 0
    ? `<div style="font-size:.7rem;color:#2D7A5F;text-align:right;margin-top:4px;"><i class="fa-solid fa-gem"></i> Loyalty credit −${money(o.discount)} (menu price ${money(o.subtotal)})</div>` : '';

const totalRow = o => `<div class="order-total"><span class="total-label">Total</span><span class="total-val">${money(o.total)}</span></div>${creditNote(o)}`;

const buttons = o => `
    <button class="btn btn-danger btn-sm" onclick="setStatus(${Number(o.id)}, 'declined', this)"><i class="fa-solid fa-xmark"></i> Decline</button>
    <button class="btn btn-gold btn-sm" onclick="setStatus(${Number(o.id)}, 'preparing', this)"><i class="fa-solid fa-check"></i> Accept</button>`;

function incomingCard(o) {
    return `<div class="order-card">
        <div style="display:flex;justify-content:space-between;"><div class="order-id">#${Number(o.id)}</div><span class="badge badge-new">New</span></div>
        <div class="order-meta">${place(o)} · ${orderTime(o)}</div>
        ${itemRows(o)}${totalRow(o)}
        <div class="order-foot">${buttons(o)}</div>
    </div>`;
}

function preorderCard(o) {
    return `<div class="preorder-card pickup">
        <div class="po-head"><div class="po-id">#${Number(o.id)}</div><span class="po-type-badge pickup">Pickup</span></div>
        <div class="po-meta">${place(o)}</div>
        <div class="po-items">${itemRows(o)}</div>
        <div class="po-total"><span class="po-total-lbl">Total</span><span class="po-total-val">${money(o.total)}</span></div>${creditNote(o)}
        <div class="po-actions">${buttons(o)}</div>
    </div>`;
}

function activeCard(o) {
    const level = { preparing: 1, ready: 2, served: 3 }[o.status];
    const steps = ['Accepted', 'Preparing', 'Ready', 'Served'].map((name, i) => {
        const state = i < level ? 'done' : i === level ? 'active' : '';
        const dot = state === 'done' ? icon('fa-check') : state === 'active' ? icon(i === 1 ? 'fa-fire' : i === 2 ? 'fa-bell' : 'fa-star') : i + 1;
        const line = i ? `<div class="step-line ${i <= level ? 'done' : ''}"></div>` : '';
        return `${line}<div class="step ${state}"><div class="step-dot">${dot}</div><span class="step-name">${name}</span></div>`;
    }).join('');

    const foot = {
        preparing: `<button class="btn btn-preparing btn-sm" onclick="setStatus(${Number(o.id)}, 'ready', this)"><i class="fa-solid fa-arrow-right"></i> Mark Ready</button>`,
        ready: `<button class="btn btn-ready btn-sm" onclick="setStatus(${Number(o.id)}, 'served', this)"><i class="fa-solid fa-concierge-bell"></i> Mark Served</button>`,
        served: `<span class="served-msg"><i class="fa-solid fa-circle-check"></i> Served</span>
                 <button class="btn btn-ghost btn-sm" onclick="archiveCard(${Number(o.id)})"><i class="fa-solid fa-archive"></i> Archive</button>`
    }[o.status];

    return `<div class="order-card">
        <div style="display:flex;justify-content:space-between;"><div class="order-id">#${Number(o.id)}</div><span class="badge badge-${o.status}">${o.status[0].toUpperCase() + o.status.slice(1)}</span></div>
        <div class="order-meta">${place(o)} · Ordered ${orderTime(o)}</div>
        <div class="stepper">${steps}</div>
        ${itemRows(o)}${totalRow(o)}
        <div class="order-foot" style="margin-top:14px;">${foot}</div>
    </div>`;
}

function draw() {
    const pending = openOrders.filter(o => o.status === 'pending');
    const incoming = pending.filter(o => o.type === 'dine-in');
    const pre = pending.filter(o => o.type === 'pickup');
    const active = openOrders.filter(o => o.status !== 'pending').concat([...servedOrders.values()]);

    const fill = (id, list, card, empty) => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = list.length ? list.map(card).join('') : emptyPanel(empty);
    };
    const count = (id, n) => {
        const el = document.getElementById(id);
        if (el) el.textContent = n;
    };

    fill('in-list', incoming, incomingCard, 'No new orders');
    fill('preorder-list', pre, preorderCard, 'No pending pre-orders');
    fill('act-list', active, activeCard, 'Nothing in the kitchen');
    count('in-count', incoming.length);
    count('pre-count', pre.length);
    count('act-count', active.length);
    count('new-count', pending.length);
}

async function loadOrders() {
    try {
        const res = await fetch(ORDERS_API + 'list.php?board=1', { credentials: 'same-origin' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error);
        openOrders = data.orders;
        const name = document.getElementById('rest-name');
        if (name) name.textContent = data.restaurant;
        draw();
    } catch (e) {
        console.error('Could not load orders:', e);
        toast(e.message || 'Could not load orders.', 'error');
    }
}

async function setStatus(id, status, button) {
    if (status === 'declined' && !confirm(`Decline order #${id}?`)) return;
    const order = openOrders.find(o => Number(o.id) === id);
    button.disabled = true;
    try {
        const res = await fetch(ORDERS_API + 'update_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ order_id: id, status })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error);
        if (status === 'served' && order) servedOrders.set(id, { ...order, status });
        toast(`Order #${id}: ${status}.`, 'success');
    } catch (e) {
        toast(e.message || 'Could not update the order.', 'error');
        button.disabled = false;
    }
    await loadOrders();
}

function archiveCard(id) {
    servedOrders.delete(id);
    draw();
}

document.addEventListener('DOMContentLoaded', () => {
    loadOrders();
    setInterval(loadOrders, 10000); // pick up new orders
});
