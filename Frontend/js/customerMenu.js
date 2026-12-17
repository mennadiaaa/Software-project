/**
 * Savouré — Restaurant Menu + In-Page Cart (Phase 1: localStorage)
 * - Menu data sourced from Backend API (no static MENU_DATA object).
 * - Cart is namespaced per customer: savoure_cart::<customerId>
 * - Pre-orders are written to a shared array (savoure_preorders) so staff can read them.
 * - Pickup-only for now. Order placement will later POST to Backend/api/orders.
 */

const ORDERS_KEY = 'savoure_preorders';

/* ---------- Loyalty points: 1 EGP paid = 1 pt earned · 100 pts = 1 EGP credit ---------- */
const POINTS_PER_CREDIT_EGP = 100;
const loyalty = { points: 0, loaded: false, use: false };

async function loadLoyalty() {
    try {
        const res  = await fetch('/Software-project/Backend/api/loyalty/balance.php', { credentials: 'same-origin' });
        const data = await res.json();
        if (res.ok && data.success) {
            loyalty.points = Number(data.points) || 0;
            loyalty.loaded = true;
        }
    } catch (e) { console.error('Could not load loyalty points', e); }
    renderCart();
}

function toggleUsePoints(checked) {
    loyalty.use = !!checked;
    renderCart();
}

/** Credit (whole EGP) the customer can use on an order of `subtotal` EGP. */
function creditFor(subtotal) {
    return Math.max(0, Math.min(Math.floor(loyalty.points / POINTS_PER_CREDIT_EGP), Math.floor(subtotal)));
}

function updateSidebarPoints() {
    const el = document.querySelector('.customer-chip .staff-branch');
    if (el) el.innerHTML = '<i class="fa-solid fa-gem"></i> ' + loyalty.points.toLocaleString() + ' Pts';
}

/* ---------- Per-customer storage keys ---------- */
function currentCustomer() {
    return window.SAVOURE_CUSTOMER || 'guest';
}
function cartKey() {
    return 'savoure_cart::' + currentCustomer();
}

/* ---------- Cart storage ---------- */
function getCart() {
    try {
        const raw = localStorage.getItem(cartKey());
        if (raw) return JSON.parse(raw);

        // Legacy migration: old unscoped cart belonged to 'sarah'
        if (currentCustomer() === 'sarah') {
            const legacy = localStorage.getItem('savoure_cart');
            if (legacy) {
                const parsed = JSON.parse(legacy);
                localStorage.setItem(cartKey(), JSON.stringify(parsed));
                localStorage.removeItem('savoure_cart');
                return parsed;
            }
        }
        return {};
    } catch(e) { return {}; }
}

function saveCart(cart) {
    localStorage.setItem(cartKey(), JSON.stringify(cart));
}

function notifyCartChanged() {
    window.dispatchEvent(new Event('cart-updated'));
}

function getRestaurantCart() {
    const cart       = getCart();
    const restaurant = window.SAVOURE_RESTAURANT;
    const out        = {};
    Object.entries(cart).forEach(([k, v]) => {
        if (v.restaurant === restaurant) out[k] = v;
    });
    return out;
}

/* ---------- Menu rendering (API-driven) ---------- */
async function renderMenu() {
    const container = document.getElementById('menu-container');
    if (!container) return;

    // Determine restaurant name from URL param or window global
    const params         = new URLSearchParams(window.location.search);
    const restaurantName = params.get('restaurant') || window.SAVOURE_RESTAURANT || '';

    if (!restaurantName) {
        container.innerHTML = `<p style="color:var(--beige);font-style:italic;">No restaurant specified.</p>`;
        return;
    }

    // Store on window so cart functions can reference it
    window.SAVOURE_RESTAURANT = restaurantName;

    try {
        const res = await fetch(
            `/Software-project/Backend/api/menu/get.php?restaurant_name=${encodeURIComponent(restaurantName)}`
        );

        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();

        if (data.error) {
            container.innerHTML = `<p style="color:var(--beige);font-style:italic;">${data.error}</p>`;
            return;
        }

        // Update hero titles if present
        const heroTitle   = document.getElementById('menu-hero-title');
        const heroCuisine = document.getElementById('menu-hero-cuisine');
        if (heroTitle)   heroTitle.textContent   = data.restaurant_name;
        if (heroCuisine) heroCuisine.textContent = data.cuisine;

        // Build menu HTML
        let html = '';
        (data.sections || []).forEach(section => {
            const iconClass = section.icon || 'fa-utensils';
            html += `<h2 class="menu-section-title"><i class="fa-solid ${iconClass}"></i> ${section.name}</h2>`;
            html += `<div class="menu-grid">`;
            (section.items || []).forEach(item => {
                const safeName = item.name.replace(/'/g, "\\'");
                html += `
                    <div class="menu-item">
                        <div class="menu-item-info">
                            <div class="menu-item-name">${item.name}</div>
                            <div class="menu-item-desc">${item.description}</div>
                            <div class="menu-item-price">${Number(item.price).toLocaleString()} EGP <small>per person</small></div>
                        </div>
                        <button class="menu-item-add" onclick="addToCart(${item.id}, '${safeName}', ${item.price})">
                            <i class="fa-solid fa-plus"></i> Add
                        </button>
                    </div>`;
            });
            html += `</div>`;
        });

        if (!html) {
            html = `<p style="color:var(--beige);font-style:italic;">Menu coming soon for this restaurant.</p>`;
        }

        container.innerHTML = html;

    } catch (err) {
        console.error('Failed to load menu:', err);
        container.innerHTML = `<p style="color:var(--beige);font-style:italic;">Could not load the menu. Please try again.</p>`;
    }
}

/* ---------- Add / remove / change qty ---------- */
function addToCart(itemId, itemName, price) {
    const restaurant = window.SAVOURE_RESTAURANT;
    const cart = getCart();
    const key  = `${restaurant}::${itemId}`;

    if (!cart[key]) {
        cart[key] = { restaurant, itemId, name: itemName, price: Number(price), qty: 0 };
    }
    cart[key].qty += 1;
    saveCart(cart);
    notifyCartChanged();

    renderCart();
    showMenuToast(`Added: ${itemName}`);
}

function changeQty(key, delta) {
    const cart = getCart();
    if (!cart[key]) return;
    cart[key].qty += delta;
    if (cart[key].qty <= 0) delete cart[key];
    saveCart(cart);
    notifyCartChanged();
    renderCart();
}

function removeLine(key) {
    const cart = getCart();
    delete cart[key];
    saveCart(cart);
    notifyCartChanged();
    renderCart();
}

function clearRestaurantCart() {
    const cart       = getCart();
    const restaurant = window.SAVOURE_RESTAURANT;
    Object.keys(cart).forEach(k => {
        if (cart[k].restaurant === restaurant) delete cart[k];
    });
    saveCart(cart);
    notifyCartChanged();
    renderCart();
}

/* ---------- Cart rendering ---------- */
function renderCart() {
    const restaurantCart = getRestaurantCart();
    const lines          = Object.entries(restaurantCart);

    const bodyEl    = document.getElementById('cart-body');
    const countEl   = document.getElementById('cart-count');
    const fabCountEl = document.getElementById('cart-fab-count');
    const totalEl   = document.getElementById('cart-total');
    const placeBtn  = document.getElementById('place-order-btn');

    let totalQty   = 0;
    let totalPrice = 0;
    lines.forEach(([k, v]) => { totalQty += v.qty; totalPrice += v.price * v.qty; });

    if (countEl)    countEl.textContent    = totalQty;
    if (fabCountEl) fabCountEl.textContent = totalQty;
    const available = creditFor(totalPrice);
    if (available === 0) loyalty.use = false;           // nothing to apply (empty cart or < 100 pts)
    const credit    = loyalty.use ? available : 0;
    const payable   = totalPrice - credit;

    if (totalEl)    totalEl.textContent    = payable.toLocaleString() + ' EGP';
    if (placeBtn)   placeBtn.disabled      = totalQty === 0;
    renderLoyaltyBox(totalPrice, available, credit, payable);

    if (!bodyEl) return;

    if (lines.length === 0) {
        bodyEl.innerHTML = `
            <div class="cart-empty">
                <i class="fa-solid fa-bag-shopping"></i>
                Your cart is empty.<br>Tap "Add" on any dish to begin.
            </div>`;
        return;
    }

    bodyEl.innerHTML = '';
    lines.forEach(([key, item]) => {
        const line     = document.createElement('div');
        line.className  = 'cart-line';
        line.innerHTML  = `
            <div class="cart-line-info">
                <div class="cart-line-name">${item.name}</div>
                <div class="cart-line-price">${Number(item.price).toLocaleString()} EGP</div>
                <div class="cart-line-qty">
                    <button class="cart-qbtn" onclick="changeQty('${key}', -1)">−</button>
                    <span class="cart-qnum">${item.qty}</span>
                    <button class="cart-qbtn" onclick="changeQty('${key}', 1)">+</button>
                </div>
            </div>
            <button class="cart-remove" onclick="removeLine('${key}')" title="Remove">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        `;
        bodyEl.appendChild(line);
    });
}

function renderLoyaltyBox(subtotal, available, credit, payable) {
    const box   = document.getElementById('loyalty-box');
    if (!box) return;
    const cb    = document.getElementById('use-points');
    const label = document.getElementById('loyalty-label');
    const sub   = document.getElementById('loyalty-sub');
    const subRow    = document.getElementById('cart-subtotal-row');
    const creditRow = document.getElementById('cart-credit-row');
    const earnNote  = document.getElementById('earn-note');

    box.style.display = loyalty.loaded ? 'block' : 'none';
    if (cb) { cb.checked = loyalty.use; cb.disabled = available === 0; }

    const bal = loyalty.points.toLocaleString();
    if (label) label.textContent = available > 0
        ? `Use my points (${bal} pts = ${Math.floor(loyalty.points / POINTS_PER_CREDIT_EGP).toLocaleString()} EGP)`
        : `Use my points (${bal} pts)`;
    if (sub) sub.textContent = loyalty.use
        ? `Using ${(credit * POINTS_PER_CREDIT_EGP).toLocaleString()} pts for ${credit.toLocaleString()} EGP off.`
        : (loyalty.points < POINTS_PER_CREDIT_EGP
            ? `Every ${POINTS_PER_CREDIT_EGP} points = 1 EGP credit. Earn 1 point per EGP you pay.`
            : (subtotal > 0 ? '' : 'Add dishes to use your credit.'));

    if (subRow)    subRow.style.display    = credit > 0 ? 'flex' : 'none';
    if (creditRow) creditRow.style.display = credit > 0 ? 'flex' : 'none';
    if (credit > 0) {
        document.getElementById('cart-subtotal').textContent = subtotal.toLocaleString() + ' EGP';
        document.getElementById('cart-credit').textContent   = '− ' + credit.toLocaleString() + ' EGP';
    }
    if (earnNote) earnNote.textContent = payable >= 1
        ? `You'll earn ${Math.floor(payable).toLocaleString()} points when your order is served.` : '';
}

/* ---------- Place pre-order (pickup only) ---------- */
async function placePreOrder() {
    const restaurantCart = getRestaurantCart();
    const lines          = Object.entries(restaurantCart);

    if (lines.length === 0) return;

    let total = 0;
    const items = lines.map(([k, v]) => {
        total += v.price * v.qty;
        return { menu_item_id: v.itemId, name: v.name, qty: v.qty, price: v.price };
    });

    const pickupTimeEl = document.getElementById('pickup-time');
    const pickupTime   = pickupTimeEl ? pickupTimeEl.value : '';

    try {
        const res = await fetch('/Software-project/Backend/api/orders/create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                restaurant_name: window.SAVOURE_RESTAURANT,
                type: 'pickup',
                items: items,
                total: total,
                use_points: loyalty.use,
                pickup_time: pickupTime
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            showMenuToast(data.error || 'Could not place pre-order.', 'error');
            return;
        }

        if (data.points_balance !== null && data.points_balance !== undefined) {
            loyalty.points = Number(data.points_balance);
            updateSidebarPoints();
        }
        loyalty.use = false;

        clearRestaurantCart();
        showConfirmation({ id: '#' + data.order_id, pickupTime, discount: data.discount, pointsUsed: data.points_used, toEarn: data.points_to_earn }, Number(data.total));
    } catch (e) {
        showMenuToast('Network error placing pre-order.', 'error');
    }
}

function showConfirmation(order, total) {
    const body = document.getElementById('cart-body');
    const foot = document.getElementById('cart-foot');

    if (body) {
        body.innerHTML = `
            <div style="text-align:center;padding:28px 12px;">
                <div style="font-size:2.6rem;color:#2D7A5F;margin-bottom:12px;">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div style="font-family:var(--serif);font-size:1.3rem;font-weight:700;color:var(--navy);margin-bottom:6px;">Pre-Order Saved</div>
                <div style="font-size:.78rem;color:var(--charcoal);opacity:.7;margin-bottom:4px;">
                    Order <strong>${order.id}</strong>
                </div>
                <div style="font-size:.78rem;color:var(--charcoal);opacity:.7;margin-bottom:16px;">
                    Pickup at ${order.pickupTime}
                </div>
                <div style="font-family:var(--serif);font-size:1.1rem;font-weight:700;color:var(--gold-dk);">
                    ${total.toLocaleString()} EGP
                </div>
                ${order.discount > 0 ? `<div style="font-size:.75rem;color:#2D7A5F;margin-top:8px;">
                    <i class="fa-solid fa-gem"></i> ${Number(order.pointsUsed).toLocaleString()} points saved you ${Number(order.discount).toLocaleString()} EGP</div>` : ''}
                ${order.toEarn > 0 ? `<div style="font-size:.75rem;color:var(--charcoal);opacity:.7;margin-top:6px;">
                    You'll earn ${Number(order.toEarn).toLocaleString()} points once it's served.</div>` : ''}
            </div>`;
    }
    if (foot) foot.style.display = 'none';

    // Restore cart UI after a few seconds
    setTimeout(() => {
        if (foot) foot.style.display = 'block';
        renderCart();
    }, 5000);
}

/* ---------- Mobile cart drawer ---------- */
function openMobileCart() {
    const panel = document.getElementById('cart-panel');
    if (panel) panel.classList.add('mobile-open');
}
function closeMobileCart() {
    const panel = document.getElementById('cart-panel');
    if (panel) panel.classList.remove('mobile-open');
}

/* ---------- Toast ---------- */
function showMenuToast(msg, type = 'success') {
    let zone = document.querySelector('.toast-zone');
    if (!zone) {
        zone           = document.createElement('div');
        zone.className  = 'toast-zone';
        document.body.appendChild(zone);
    }
    const t     = document.createElement('div');
    t.className  = 'toast ' + type;
    t.textContent = msg;
    zone.appendChild(t);
    setTimeout(() => { t.classList.add('fade-out'); setTimeout(() => t.remove(), 300); }, 2600);
}

/* ---------- Init ---------- */
document.addEventListener('DOMContentLoaded', () => {
    renderMenu();   // async – fetches from API, then renders
    renderCart();
    loadLoyalty();  // async – then re-renders the cart with the points box
});
