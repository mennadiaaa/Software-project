/**
 * Savouré Staff — Customer Pre-Orders Panel (Database-backed)
 */

let cachedOrders = [];

function escapeH(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

async function renderPreOrders() {
    const container = document.getElementById('preorder-list');
    const countEl   = document.getElementById('pre-count');
    if (!container) return;

    try {
        const res = await fetch('/Software-project/Backend/api/orders/list.php?type=pickup', {
            credentials: 'same-origin'
        });
        if (!res.ok) throw new Error('Failed to load pre-orders');
        cachedOrders = await res.json();
    } catch (e) {
        console.error('Error loading preorders:', e);
        cachedOrders = [];
    }

    const pendingList = cachedOrders.filter(o => o.status === 'pending');
    if (countEl) countEl.textContent = pendingList.length;

    if (pendingList.length === 0) {
        container.innerHTML = `
            <div class="empty-panel" style="grid-column:1/-1;">
                <i class="fa-solid fa-bag-shopping"></i>
                <p style="font-family:var(--serif);font-style:italic;">No pending pre-orders right now.</p>
            </div>`;
    } else {
        container.innerHTML = '';
        pendingList.forEach(o => {
            const isPickup = o.type === 'pickup';
            const timeInfo = `<i class="fa-regular fa-clock"></i>Pickup ${escapeH(o.pickup_time || '—')}`;
            const itemsHtml = (o.items || []).map(it => `
                <div class="po-item">
                    <span class="qty">×${it.qty}</span>
                    <span class="nm">${escapeH(it.name)}</span>
                    <span class="pr">${(Number(it.price) * Number(it.qty)).toLocaleString()} EGP</span>
                </div>`).join('');

            const card = document.createElement('div');
            card.className = `preorder-card ${o.type}`;
            card.id = `po-${o.id}`;
            card.innerHTML = `
                <div class="po-head">
                    <div class="po-id">#${escapeH(o.id)}</div>
                    <span class="po-type-badge ${o.type}">
                        <i class="fa-solid ${isPickup ? 'fa-bag-shopping' : 'fa-utensils'}"></i>
                        ${isPickup ? 'Pickup' : 'Dine-In'}
                    </span>
                </div>
                <div class="po-meta">${timeInfo} &nbsp;·&nbsp; <i class="fa-regular fa-user"></i>${escapeH(o.customer_name || 'Guest')}</div>
                <div class="po-items">${itemsHtml}</div>
                <div class="po-total">
                    <span class="po-total-lbl">Total</span>
                    <span class="po-total-val">${Number(o.total).toLocaleString()} EGP</span>
                </div>
                <div class="po-actions">
                    <button class="btn btn-danger btn-sm" onclick="declinePreOrder(${o.id})">
                        <i class="fa-solid fa-xmark"></i> Decline
                    </button>
                    <button class="btn btn-gold btn-sm" onclick="acceptPreOrder(${o.id})">
                        <i class="fa-solid fa-check"></i> Accept
                    </button>
                </div>`;
            container.appendChild(card);
        });
    }

    // Also render active (preparing/ready) pickup orders
    const actList = document.getElementById('act-list');
    if (actList) {
        document.querySelectorAll('#act-list .preorder-active-card').forEach(el => el.remove());
        cachedOrders
            .filter(o => o.status === 'preparing' || o.status === 'ready')
            .forEach(o => pushToActiveColumn(o));
        const actCountEl = document.getElementById('act-count');
        if (actCountEl) actCountEl.textContent = document.querySelectorAll('#act-list .order-card').length;
    }
}

async function updateOrderStatus(orderId, status) {
    const res = await fetch('/Software-project/Backend/api/orders/update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ order_id: orderId, status })
    });
    return res.ok;
}

async function acceptPreOrder(orderId) {
    const ok = await updateOrderStatus(orderId, 'preparing');
    if (ok) {
        if (typeof toast === 'function') toast('Pre-order accepted — moved to Active.', 'success');
        await renderPreOrders();
    } else if (typeof toast === 'function') {
        toast('Could not accept pre-order.', 'error');
    }
}

async function declinePreOrder(orderId) {
    const ok = await updateOrderStatus(orderId, 'served');
    if (ok) {
        if (typeof toast === 'function') toast('Pre-order declined.', 'error');
        await renderPreOrders();
    }
}

function pushToActiveColumn(order) {
    const actList = document.getElementById('act-list');
    if (!actList) return;

    const safeId = `po-act-${order.id}`;
    const isReady = order.status === 'ready';
    const step = isReady ? 2 : 1;

    const itemsHtml = (order.items || []).map(it => `
        <div class="o-item">
            <span class="o-qty">×${it.qty}</span>
            <span class="o-name">${escapeH(it.name)}</span>
            <span class="o-price">${(Number(it.price) * Number(it.qty)).toLocaleString()} EGP</span>
        </div>`).join('');

    const el = document.createElement('div');
    el.className = 'order-card preorder-active-card';
    el.id = safeId;
    el.dataset.orderId = order.id;
    el.dataset.step = String(step);
    el.innerHTML = `
        <div class="order-head">
            <div>
                <div class="order-num">#${escapeH(order.id)}</div>
                <div class="order-meta">
                    Pickup (${escapeH(order.pickup_time || '—')}) · ${escapeH(order.customer_name || 'Guest')}
                </div>
            </div>
            <span class="badge ${isReady ? 'badge-ready' : 'badge-preparing'}" id="bdg-${safeId}">${isReady ? 'Ready' : 'Preparing'}</span>
        </div>
        <div class="stepper">
            <div class="step done"><div class="step-dot"><i class="fa-solid fa-check" style="font-size:.6rem;"></i></div><span class="step-name">Placed</span></div>
            <div class="step-line done"></div>
            <div class="step ${isReady ? 'done' : 'active'}"><div class="step-dot"><i class="fa-solid ${isReady ? 'fa-check' : 'fa-fire'}" style="font-size:.6rem;"></i></div><span class="step-name">Preparing</span></div>
            <div class="step-line ${isReady ? 'done' : ''}" id="ln-${safeId}-2"></div>
            <div class="step ${isReady ? 'active' : ''}" id="stp-ready-${safeId}"><div class="step-dot">${isReady ? '<i class="fa-solid fa-bell" style="font-size:.6rem;"></i>' : '3'}</div><span class="step-name">Ready</span></div>
            <div class="step-line" id="ln-${safeId}-3"></div>
            <div class="step" id="stp-served-${safeId}"><div class="step-dot">4</div><span class="step-name">Served</span></div>
        </div>
        ${itemsHtml}
        <div class="order-total">
            <span class="total-label">Total</span>
            <span class="total-val">${Number(order.total).toLocaleString()} EGP</span>
        </div>
        <div class="order-foot" id="ft-${safeId}" style="margin-top:14px;">
            <span style="font-size:.7rem;color:var(--beige);">Next:</span>
            <button class="btn ${isReady ? 'btn-ready' : 'btn-preparing'} btn-sm" onclick="advancePreOrder('${safeId}', ${order.id})">
                <i class="fa-solid ${isReady ? 'fa-concierge-bell' : 'fa-arrow-right'}"></i> ${isReady ? 'Mark Served' : 'Mark Ready'}
            </button>
        </div>`;

    actList.appendChild(el);
}

async function advancePreOrder(safeId, orderId) {
    const card = document.getElementById(safeId);
    if (!card) return;
    const step = +card.dataset.step;
    const nextStatus = step === 1 ? 'ready' : 'served';

    const ok = await updateOrderStatus(orderId, nextStatus);
    if (!ok) {
        if (typeof toast === 'function') toast('Could not update order status.', 'error');
        return;
    }

    if (typeof toast === 'function') {
        toast(step === 1 ? 'Pre-order ready — please serve.' : 'Pre-order served.', 'success');
    }
    await renderPreOrders();
}

document.addEventListener('DOMContentLoaded', () => {
    renderPreOrders();
});
