/* Savouré — Admin Menu Management */

const API = '/Software-project/Backend/api';

const state = {
    restaurants: [],
    restaurantId: 0,
    sections: [],
    activeSectionId: null,
    editingSectionId: null,
    editingItemId: null,
};

/* ---------- Utilities ---------- */
function esc(s) {
    if (s == null) return '';
    return String(s).replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
}
function fmtPrice(p) {
    return Number(p).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}
const ICON_ALIASES = { 'cake': 'cake-candles', 'magic': 'wand-magic-sparkles', 'soup': 'bowl-food', 'chef-hat': 'kitchen-set' };
function iconClass(icon) {
    let clean = String(icon || '').replace(/^fa-(solid|regular)\s+/, '').replace(/^fa-/, '').trim().toLowerCase();
    if (!/^[a-z0-9-]+$/.test(clean)) clean = '';
    return clean ? `fa-solid fa-${ICON_ALIASES[clean] || clean}` : 'fa-solid fa-utensils';
}
function setRestaurantInUrl(id) {
    const url = new URL(window.location.href);
    url.searchParams.set('restaurant_id', id);
    history.replaceState(null, '', url);
}
function showToast(msg, type = 'success') {
    let zone = document.querySelector('.toast-zone');
    if (!zone) { zone = document.createElement('div'); zone.className = 'toast-zone'; document.body.appendChild(zone); }
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    zone.appendChild(t);
    setTimeout(() => { t.classList.add('fade-out'); setTimeout(() => t.remove(), 300); }, 3200);
}

async function apiGet(path) {
    const res = await fetch(API + path, { credentials: 'same-origin' });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
    return data;
}
async function apiPost(path, body) {
    console.log('[adminMenu] POST', path, body);   // dev helper — remove after debugging
    const res = await fetch(API + path, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    console.log('[adminMenu] RESP', path, res.status, data);   // dev helper — remove after debugging
    if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
    return data;
}

/* ---------- Load restaurants + initial data ---------- */
async function loadRestaurants() {
    const list = await apiGet('/restaurants/index.php');
    state.restaurants = list || [];
    if (!state.restaurants.length) {
        const picker = document.getElementById('rest-picker');
        picker.innerHTML = '<option value="">No restaurants yet</option>';
        picker.disabled = true;
        document.getElementById('sections-list').innerHTML =
            `<div class="empty-panel"><i class="fa-solid fa-store"></i><p>Add a restaurant first.</p></div>`;
        showToast('No restaurants found. Create one first.', 'error');
        return;
    }
    const wanted = Number(window.SAVOURE_INITIAL_RESTAURANT) || 0;
    const found = state.restaurants.some(r => r.id === wanted);
    state.restaurantId = found ? wanted : state.restaurants[0].id;
    setRestaurantInUrl(state.restaurantId);

    const picker = document.getElementById('rest-picker');
    picker.innerHTML = state.restaurants
        .map(r => `<option value="${r.id}" ${r.id === state.restaurantId ? 'selected' : ''}>${esc(r.name)}</option>`)
        .join('');
    picker.addEventListener('change', async (e) => {
        state.restaurantId = Number(e.target.value);
        state.activeSectionId = null;
        setRestaurantInUrl(state.restaurantId);
        try { await loadMenu(); } catch (err) { showToast(err.message, 'error'); }
    });
}

async function loadMenu() {
    const data = await apiGet(`/menu/menu_get.php?restaurant_id=${state.restaurantId}`);
    state.sections = data.sections || [];
    if (state.activeSectionId && !state.sections.some(s => s.id === state.activeSectionId)) {
        state.activeSectionId = null;
    }
    if (!state.activeSectionId && state.sections.length) {
        state.activeSectionId = state.sections[0].id;
    }
    renderSections();
    renderItems();
}

/* ---------- Render sections ---------- */
function renderSections() {
    const list = document.getElementById('sections-list');
    const countEl = document.getElementById('sec-count');
    countEl.textContent = state.sections.length;

    if (!state.sections.length) {
        list.innerHTML = `<div class="empty-panel"><i class="fa-solid fa-layer-group"></i><p>No sections yet. Click "Add Section" to create one.</p></div>`;
        return;
    }

    list.innerHTML = state.sections.map((s, i) => `
        <div class="sec-row ${s.id === state.activeSectionId ? 'active' : ''}" data-id="${s.id}">
            <div class="sec-icon"><i class="${iconClass(s.icon)}"></i></div>
            <div class="sec-main">
                <div class="sec-name">${esc(s.name)}</div>
                <div class="sec-meta">${s.items.length} item${s.items.length === 1 ? '' : 's'}</div>
            </div>
            <div class="sec-actions">
                <button type="button" class="sec-btn" title="Move up" data-action="up" ${i === 0 ? 'disabled' : ''}><i class="fa-solid fa-arrow-up"></i></button>
                <button type="button" class="sec-btn" title="Move down" data-action="down" ${i === state.sections.length - 1 ? 'disabled' : ''}><i class="fa-solid fa-arrow-down"></i></button>
                <button type="button" class="sec-btn" title="Edit" data-action="edit"><i class="fa-solid fa-pen"></i></button>
                <button type="button" class="sec-btn danger" title="Delete" data-action="delete"><i class="fa-solid fa-trash-can"></i></button>
            </div>
        </div>
    `).join('');

    list.querySelectorAll('.sec-row').forEach(row => {
        const id = Number(row.dataset.id);
        row.addEventListener('click', (e) => {
            if (e.target.closest('[data-action]')) return;
            state.activeSectionId = id;
            renderSections();
            renderItems();
        });
        row.querySelectorAll('[data-action]').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const action = btn.dataset.action;
                if (action === 'edit')   return openSectionModal(id);
                if (action === 'delete') return deleteSection(id);
                if (action === 'up')     return moveSection(id, -1);
                if (action === 'down')   return moveSection(id, +1);
            });
        });
    });
}

/* ---------- Render items ---------- */
function renderItems() {
    const panel = document.getElementById('items-list');
    const toolbar = document.getElementById('item-toolbar');
    const titleEl = document.getElementById('items-panel-title');
    const toolbarTitle = document.getElementById('item-toolbar-title');
    const countEl = document.getElementById('item-count');

    const section = state.sections.find(s => s.id === state.activeSectionId);
    if (!section) {
        toolbar.style.display = 'none';
        titleEl.textContent = 'Items';
        countEl.textContent = '0';
        panel.innerHTML = `<div class="empty-panel"><i class="fa-solid fa-utensils"></i><p>Select a section to see its items.</p></div>`;
        return;
    }

    toolbar.style.display = 'flex';
    titleEl.textContent = section.name;
    toolbarTitle.textContent = `Items in "${section.name}"`;
    countEl.textContent = section.items.length;

    if (!section.items.length) {
        panel.innerHTML = `<div class="empty-panel"><i class="fa-solid fa-plate-wheat"></i><p>No items in this section yet.</p></div>`;
        return;
    }

   panel.innerHTML = section.items.map((it, i) => {
    // Effective availability: an item is "sold out" when is_available = 0 OR stock_qty = 0
    const isSoldOut = it.stock_qty !== null && it.stock_qty !== undefined && it.stock_qty === 0;
    const isHidden  = !it.is_available;
    const effectiveUnavailable = isSoldOut || isHidden;

    // Pill state: shows what the customer would experience
    // - Available (green): is_available = 1 AND (stock null OR stock > 0)
    // - Hidden (red):      is_available = 0
    // - Sold out (red):    stock_qty = 0
    let pillText, pillClass, pillIcon;
    if (isHidden) {
        pillText = 'Hidden'; pillClass = 'off'; pillIcon = 'circle-xmark';
    } else if (isSoldOut) {
        pillText = 'Sold out'; pillClass = 'off'; pillIcon = 'circle-xmark';
    } else {
        pillText = 'Available'; pillClass = 'on'; pillIcon = 'circle-check';
    }

    // Secondary line under the pill
    let stockHtml = '';
    if (it.stock_qty !== null && it.stock_qty !== undefined) {
        if (it.stock_qty === 0) {
            // No duplicate "Sold out" line — the pill already says it
            stockHtml = '';
        } else {
            stockHtml = `<div class="stock-label ${it.stock_qty <= 3 ? 'low' : 'ok'}">${it.stock_qty} in stock</div>`;
        }
    } else {
        stockHtml = `<div class="stock-label none">Unlimited</div>`;
    }

    return `
    <div class="item-row ${effectiveUnavailable ? 'is-unavailable' : ''}" data-id="${it.id}">
        <div>
            <div class="item-name">${esc(it.name)}</div>
            ${it.description ? `<div class="item-desc">${esc(it.description)}</div>` : ''}
        </div>
        <div class="item-price">${fmtPrice(it.price)} EGP</div>
   <div class="avail-col">
    <button type="button"
            class="avail-pill ${pillClass} ${isSoldOut && !isHidden ? 'locked' : ''}"
            data-action="${isSoldOut && !isHidden ? '' : 'toggle'}"
            ${isSoldOut && !isHidden ? 'disabled' : ''}
            title="${(isSoldOut && !isHidden) ? 'Sold out — use Edit to change stock' : (isHidden ? 'Click to show on customer menu' : 'Click to hide from customer menu')}">
        <i class="fa-solid fa-${pillIcon}"></i>
        ${pillText}
    </button>
    ${stockHtml}
</div>
        <div class="item-actions">
            <button type="button" class="item-reorder-btn" title="Move up" data-action="up" ${i === 0 ? 'disabled' : ''}><i class="fa-solid fa-arrow-up"></i></button>
            <button type="button" class="item-reorder-btn" title="Move down" data-action="down" ${i === section.items.length - 1 ? 'disabled' : ''}><i class="fa-solid fa-arrow-down"></i></button>
            <button type="button" class="item-reorder-btn" title="Edit" data-action="edit"><i class="fa-solid fa-pen"></i></button>
            <button type="button" class="item-reorder-btn" title="Delete" data-action="delete"><i class="fa-solid fa-trash-can"></i></button>
        </div>
    </div>`;
}).join('');

    panel.querySelectorAll('.item-row').forEach(row => {
        const id = Number(row.dataset.id);
        row.querySelectorAll('[data-action]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const action = btn.dataset.action;
                if (action === 'edit')   return openItemModal(id);
                if (action === 'delete') return deleteItem(id);
                if (action === 'toggle') return toggleItemAvailability(id);
                if (action === 'up')     return moveItem(id, -1);
                if (action === 'down')   return moveItem(id, +1);
            });
        });
    });
}

/* ---------- Section modal ---------- */
function openSectionModal(id = null) {
    state.editingSectionId = id;
    const isEdit = id !== null;
    document.getElementById('section-modal-title').textContent = isEdit ? 'Edit Section' : 'Add Section';
    document.getElementById('section-submit-btn').textContent = isEdit ? 'Save Changes' : 'Create Section';

    if (isEdit) {
        const s = state.sections.find(x => x.id === id);
        document.getElementById('sec-name').value = s ? s.name : '';
        document.getElementById('sec-icon').value = s ? (s.icon || '') : '';
    } else {
        document.getElementById('section-form').reset();
    }
    document.getElementById('section-modal').classList.add('open');
    setTimeout(() => document.getElementById('sec-name').focus(), 50);
}
function closeSectionModal() {
    document.getElementById('section-modal').classList.remove('open');
    state.editingSectionId = null;
}

async function submitSection(e) {
    e.preventDefault();
    const name = document.getElementById('sec-name').value.trim();
    const icon = document.getElementById('sec-icon').value.trim();
    if (!name) return showToast('Section name is required.', 'error');

    const btn = document.getElementById('section-submit-btn');
    btn.disabled = true;
    try {
        if (state.editingSectionId === null) {
            await apiPost('/menu/sections_create.php', { restaurant_id: state.restaurantId, name, icon });
            showToast('Section created.', 'success');
        } else {
            await apiPost('/menu/sections_update.php', { id: state.editingSectionId, name, icon });
            showToast('Section updated.', 'success');
        }
        closeSectionModal();
        await loadMenu();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

async function deleteSection(id) {
    const s = state.sections.find(x => x.id === id);
    if (!s) return;
    const msg = s.items.length
        ? `Delete "${s.name}"? This section has ${s.items.length} item${s.items.length === 1 ? '' : 's'} and they will all be deleted too.`
        : `Delete section "${s.name}"?`;
    if (!confirm(msg)) return;

    try {
        await apiPost('/menu/sections_delete.php', { id });
        if (state.activeSectionId === id) state.activeSectionId = null;
        showToast('Section deleted.', 'success');
        await loadMenu();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function moveSection(id, delta) {
    const idx = state.sections.findIndex(s => s.id === id);
    if (idx < 0) return;
    const newIdx = idx + delta;
    if (newIdx < 0 || newIdx >= state.sections.length) return;

    const reordered = state.sections.slice();
    [reordered[idx], reordered[newIdx]] = [reordered[newIdx], reordered[idx]];
    const orderedIds = reordered.map(s => s.id);

    state.sections = reordered;
    renderSections();

    try {
        await apiPost('/menu/sections_reorder.php', { restaurant_id: state.restaurantId, ordered_ids: orderedIds });
    } catch (err) {
        showToast(err.message, 'error');
        await loadMenu();
    }
}

/* ---------- Item modal ---------- */
function openItemModal(id = null) {
    if (!state.activeSectionId) return showToast('Select a section first.', 'error');
    state.editingItemId = id;
    const isEdit = id !== null;
    document.getElementById('item-modal-title').textContent = isEdit ? 'Edit Item' : 'Add Item';
    document.getElementById('item-submit-btn').textContent = isEdit ? 'Save Changes' : 'Create Item';

    const stockEl = document.getElementById('item-stock');

    if (isEdit) {
        const s = state.sections.find(x => x.id === state.activeSectionId);
        const it = s.items.find(x => x.id === id);
        document.getElementById('item-name').value = it.name;
        document.getElementById('item-desc').value = it.description || '';
        document.getElementById('item-price').value = it.price;
        document.getElementById('item-avail').value = it.is_available ? '1' : '0';
        if (stockEl) {
            stockEl.value = (it.stock_qty === null || it.stock_qty === undefined) ? '' : it.stock_qty;
        }
    } else {
        document.getElementById('item-form').reset();
        document.getElementById('item-avail').value = '1';
        if (stockEl) stockEl.value = '';
    }
    document.getElementById('item-modal').classList.add('open');
    setTimeout(() => document.getElementById('item-name').focus(), 50);
}
function closeItemModal() {
    document.getElementById('item-modal').classList.remove('open');
    state.editingItemId = null;
}

async function submitItem(e) {
    e.preventDefault();
    const name = document.getElementById('item-name').value.trim();
    const description = document.getElementById('item-desc').value.trim();
    const price = document.getElementById('item-price').value;
    const is_available = Number(document.getElementById('item-avail').value);

    const stockEl = document.getElementById('item-stock');
    let stock_qty;
    if (stockEl) {
        const stockRaw = stockEl.value.trim();
        if (stockRaw === '') {
            stock_qty = null;
        } else {
            const parsed = Number(stockRaw);
            if (isNaN(parsed) || parsed < 0) {
                return showToast('Stock quantity must be a non-negative number.', 'error');
            }
            stock_qty = Math.floor(parsed);
        }
    } else {
        stock_qty = null;
    }

    if (!name) return showToast('Item name is required.', 'error');
    if (!price || Number(price) <= 0) return showToast('Price must be greater than 0.', 'error');

    const btn = document.getElementById('item-submit-btn');
    btn.disabled = true;
    try {
        const payload = {
            name,
            description,
            price: Number(price),
            is_available,
            stock_qty,
        };
        if (state.editingItemId === null) {
            payload.section_id = state.activeSectionId;
            await apiPost('/menu/items_create.php', payload);
            showToast('Item created.', 'success');
        } else {
            payload.id = state.editingItemId;
            await apiPost('/menu/items_update.php', payload);
            showToast('Item updated.', 'success');
        }
        closeItemModal();
        await loadMenu();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled = false;
    }
}

async function deleteItem(id) {
    if (!confirm('Delete this item?')) return;
    try {
        await apiPost('/menu/items_delete.php', { id });
        showToast('Item deleted.', 'success');
        await loadMenu();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function toggleItemAvailability(id) {
    const s = state.sections.find(x => x.id === state.activeSectionId);
    const it = s.items.find(x => x.id === id);
    if (!it) return;

    // Sold out (is_available=1, stock=0) cannot be toggled — must use Edit to change stock
    const isSoldOut = it.stock_qty !== null && it.stock_qty !== undefined && it.stock_qty === 0;
    if (it.is_available && isSoldOut) return;

    try {
        await apiPost('/menu/items_update.php', {
            id: it.id,
            name: it.name,
            description: it.description || '',
            price: it.price,
            is_available: it.is_available ? 0 : 1,
            stock_qty: it.stock_qty === undefined ? null : it.stock_qty,
        });
        await loadMenu();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function moveItem(id, delta) {
    const s = state.sections.find(x => x.id === state.activeSectionId);
    if (!s) return;
    const idx = s.items.findIndex(x => x.id === id);
    if (idx < 0) return;
    const newIdx = idx + delta;
    if (newIdx < 0 || newIdx >= s.items.length) return;

    const reordered = s.items.slice();
    [reordered[idx], reordered[newIdx]] = [reordered[newIdx], reordered[idx]];
    const orderedIds = reordered.map(x => x.id);

    s.items = reordered;
    renderItems();

    try {
        await apiPost('/menu/items_reorder.php', { section_id: s.id, ordered_ids: orderedIds });
    } catch (err) {
        showToast(err.message, 'error');
        await loadMenu();
    }
}

/* ---------- Init ---------- */
document.addEventListener('DOMContentLoaded', async () => {
    document.getElementById('section-form').addEventListener('submit', submitSection);
    document.getElementById('item-form').addEventListener('submit', submitItem);
    document.getElementById('section-modal').addEventListener('click', e => { if (e.target.id === 'section-modal') closeSectionModal(); });
    document.getElementById('item-modal').addEventListener('click', e => { if (e.target.id === 'item-modal') closeItemModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeSectionModal(); closeItemModal(); } });

    try {
        await loadRestaurants();
        if (state.restaurantId) await loadMenu();
    } catch (err) {
        showToast(err.message, 'error');
    }
});