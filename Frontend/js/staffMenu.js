/* Savouré Staff — Read-only menu preview (own restaurant) */
(function () {
    const API = '/Software-project/Backend/api/menu/staff_get.php';

    const ICON_ALIASES = { 'cake': 'cake-candles', 'magic': 'wand-magic-sparkles', 'soup': 'bowl-food', 'chef-hat': 'kitchen-set' };
    function iconClass(icon) {
        let clean = String(icon || '').replace(/^fa-(solid|regular)\s+/, '').replace(/^fa-/, '').trim().toLowerCase();
        if (!/^[a-z0-9-]+$/.test(clean)) clean = '';
        return clean ? `fa-solid fa-${ICON_ALIASES[clean] || clean}` : 'fa-solid fa-utensils';
    }
    function esc(s) {
        if (s == null) return '';
        return String(s).replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
    }
    function fmtPrice(p) {
        return Number(p).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    const state = { sections: [], activeSectionId: null };

    function renderSections() {
        const list = document.getElementById('sections-list');
        const countEl = document.getElementById('sec-count');
        countEl.textContent = state.sections.length;

        if (!state.sections.length) {
            list.innerHTML = `<div class="empty-panel"><i class="fa-solid fa-layer-group"></i><p>This restaurant has no menu sections yet.</p></div>`;
            return;
        }

        list.innerHTML = state.sections.map(s => `
            <div class="sec-row ${s.id === state.activeSectionId ? 'active' : ''}" data-id="${s.id}">
                <div class="sec-icon"><i class="${iconClass(s.icon)}"></i></div>
                <div class="sec-main">
                    <div class="sec-name">${esc(s.name)}</div>
                    <div class="sec-meta">${s.items.length} item${s.items.length === 1 ? '' : 's'}</div>
                </div>
            </div>
        `).join('');

        list.querySelectorAll('.sec-row').forEach(row => {
            row.addEventListener('click', () => {
                state.activeSectionId = Number(row.dataset.id);
                renderSections();
                renderItems();
            });
        });
    }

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
        toolbarTitle.textContent = `"${section.name}"`;
        countEl.textContent = section.items.length;

        if (!section.items.length) {
            panel.innerHTML = `<div class="empty-panel"><i class="fa-solid fa-plate-wheat"></i><p>No items in this section.</p></div>`;
            return;
        }

        panel.innerHTML = section.items.map(it => {
            const unavailable = !it.is_available || (it.stock_qty !== null && it.stock_qty === 0);
            let stockText = '';
            let stockClass = 'none';
            if (it.stock_qty !== null && it.stock_qty !== undefined) {
                if (it.stock_qty === 0) { stockText = 'Sold out'; stockClass = 'out'; }
                else { stockText = `${it.stock_qty} in stock`; stockClass = it.stock_qty <= 3 ? 'low' : 'ok'; }
            }

            return `
                <div class="item-row ${unavailable ? 'is-hidden' : ''}">
                    <div>
                        <div class="item-name">${esc(it.name)}</div>
                        ${it.description ? `<div class="item-desc">${esc(it.description)}</div>` : ''}
                    </div>
                    <div class="item-price">
                        ${fmtPrice(it.price)} EGP
                        ${stockText ? `<div class="stock-label ${stockClass}">${esc(stockText)}</div>` : ''}
                    </div>
                    <div style="text-align:right;">
                        <span class="avail-pill ${unavailable ? 'off' : 'on'}">
                            <i class="fa-solid fa-${unavailable ? 'circle-xmark' : 'circle-check'}"></i>
                            ${unavailable ? 'Unavailable' : 'Available'}
                        </span>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function load() {
        try {
            const res = await fetch(API, { credentials: 'same-origin' });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.error || 'Failed to load menu');

            state.sections = data.sections || [];
            if (!state.sections.some(s => s.id === state.activeSectionId)) {
                state.activeSectionId = state.sections.length ? state.sections[0].id : null;
            }
            const restName = document.getElementById('rest-name');
            if (restName && data.restaurant) restName.textContent = data.restaurant.name;

            renderSections();
            renderItems();
        } catch (e) {
            document.getElementById('sections-list').innerHTML =
                `<div class="empty-panel"><i class="fa-solid fa-triangle-exclamation"></i><p>Could not load the menu.</p></div>`;
            document.getElementById('items-list').innerHTML =
                `<div class="empty-panel"><i class="fa-solid fa-triangle-exclamation"></i><p>${esc(e.message)}</p></div>`;
        }
    }

    (function tick() {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        const c = document.getElementById('clk'), dt = document.getElementById('clk-date');
        if (c) c.textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
        if (dt) dt.textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
        setTimeout(tick, 1000);
    })();

    document.addEventListener('DOMContentLoaded', load);
})();