const DEFAULT_FALLBACK_IMAGE = "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80";

let currentCuisineFilter = 'all';
let currentSearchQuery = '';
let cachedRestaurants = [];
let cachedUsers = [];
let cachedStats = null;          // from restaurants/stats.php (null if unavailable)
let editingRestaurantId = null;  // null = "add" mode, number = "edit" mode

const API_BASE = '/Software-project/Backend/api';
const MENU_PAGE = 'menu_management.php';

// Accepts either a plain array or { users: [...] } / { data: [...] }
function asArray(data, key) {
    if (Array.isArray(data)) return data;
    if (data && Array.isArray(data[key])) return data[key];
    if (data && Array.isArray(data.data)) return data.data;
    return [];
}

async function fetchRestaurantsAndUsers() {
    try {
        const [restRes, usersRes, statsRes] = await Promise.all([
            fetch(`${API_BASE}/restaurants/index.php`, { credentials: 'same-origin' }),
            fetch(`${API_BASE}/users/index.php?role=staff`, { credentials: 'same-origin' }),
            fetch(`${API_BASE}/restaurants/stats.php`, { credentials: 'same-origin' }).catch(() => null)
        ]);
        cachedRestaurants = restRes.ok ? asArray(await restRes.json(), 'restaurants') : [];
        cachedUsers = usersRes.ok ? asArray(await usersRes.json().catch(() => []), 'users') : [];
        cachedStats = statsRes && statsRes.ok ? await statsRes.json().catch(() => null) : null;
    } catch (e) {
        console.error('Error fetching restaurants:', e);
        showToast('Could not load restaurants from database.', 'error');
    }
}

function updateRestaurantStats(restaurants, staffUsers) {
    const totalEl = document.getElementById('stat-total-restaurants');
    const cuisinesEl = document.getElementById('stat-total-cuisines');
    const staffEl = document.getElementById('stat-assigned-staff');

    const categories = new Set(restaurants.map(r => r.category).filter(Boolean));
    const assignedStaffCount = staffUsers.filter(u => u.assigned_restaurant).length;

    // Prefer the server's numbers; fall back to counting on the client.
    const s = cachedStats && cachedStats.success ? cachedStats : null;
    if (totalEl) totalEl.textContent = s ? s.total_restaurants : restaurants.length;
    if (cuisinesEl) cuisinesEl.textContent = categories.size;
    if (staffEl) staffEl.textContent = s ? s.assigned_staff : assignedStaffCount;
}

async function renderRestaurants(refetch = true) {
    if (refetch) {
        await fetchRestaurantsAndUsers();
    }

    const restaurants = cachedRestaurants;
    const users = cachedUsers;
    const grid = document.getElementById('restaurants-grid');
    const emptyState = document.getElementById('restaurants-empty-state');

    if (!grid) return;

    const filtered = restaurants.filter(r => {
        const matchesCategory = currentCuisineFilter === 'all' ||
            (r.category && r.category.toLowerCase() === currentCuisineFilter.toLowerCase()) ||
            (r.cuisine && r.cuisine.toLowerCase().includes(currentCuisineFilter.toLowerCase()));

        const q = currentSearchQuery.toLowerCase();
        const matchesSearch = r.name.toLowerCase().includes(q) ||
            (r.cuisine && r.cuisine.toLowerCase().includes(q)) ||
            (r.address && r.address.toLowerCase().includes(q));

        return matchesCategory && matchesSearch;
    });

    updateRestaurantStats(restaurants, users);

    if (filtered.length === 0) {
        grid.innerHTML = '';
        if (emptyState) emptyState.style.display = 'block';
        return;
    }

    if (emptyState) emptyState.style.display = 'none';
    grid.innerHTML = '';

    filtered.forEach(r => {
        const assignedStaff = users.filter(u => u.assigned_restaurant === r.name);
        const counts = (cachedStats && cachedStats.per_restaurant && cachedStats.per_restaurant[r.id]) || null;
        const staffCount = counts ? counts.staff : assignedStaff.length;
        const staffCountText = staffCount === 1 ? '1 Staff Member' : `${staffCount} Staff Members`;
        const menuText = counts
            ? `${counts.sections} section${counts.sections === 1 ? '' : 's'} · ${counts.items} dish${counts.items === 1 ? '' : 'es'}`
            : '';
        const staffNamesText = assignedStaff.length > 0
            ? assignedStaff.map(s => `${s.first_name} ${s.last_name}`).join(', ')
            : 'No staff assigned yet';

        const card = document.createElement('div');
        card.className = 'admin-rest-card';
        card.innerHTML = `
            <div class="admin-rest-img-wrap">
                <img src="${escapeHtml(r.image_url || DEFAULT_FALLBACK_IMAGE)}" alt="${escapeHtml(r.name)}" class="admin-rest-img" onerror="this.onerror=null;this.src='${DEFAULT_FALLBACK_IMAGE}'">
                <span class="admin-rest-badge">${escapeHtml(r.category || r.cuisine)}</span>
            </div>
            <div class="admin-rest-body">
                <div class="admin-rest-head">
                    <h3 class="admin-rest-title">${escapeHtml(r.name)}</h3>
                    <span class="admin-rest-rating"><i class="fa-solid fa-star"></i> ${escapeHtml(String(r.rating || '5.0'))}</span>
                </div>
                <p class="admin-rest-cuisine">${escapeHtml(r.cuisine)}</p>
                <p class="admin-rest-desc">${escapeHtml(r.description || '')}</p>
                <div class="admin-rest-meta">
                    <div class="admin-meta-row"><i class="fa-solid fa-location-dot"></i><span>${escapeHtml(r.address || 'Cairo')}</span></div>
                    <div class="admin-meta-row"><i class="fa-solid fa-clock"></i><span>${escapeHtml(r.hours || '12:00 PM - 12:00 AM')}</span></div>
                    <div class="admin-meta-row"><i class="fa-solid fa-users"></i><span><strong>${staffCountText}</strong><span class="admin-meta-sub">${escapeHtml(staffNamesText)}</span></span></div>
                    ${menuText ? `<div class="admin-meta-row"><i class="fa-solid fa-book-open"></i><span>${menuText}</span></div>` : ''}
                </div>
                <div class="admin-rest-actions">
                    <a class="btn btn-primary btn-sm" href="${MENU_PAGE}?restaurant_id=${r.id}">
                        <i class="fa-solid fa-book-open"></i> Menu
                    </a>
                    <button type="button" class="btn btn-ghost btn-sm" onclick="openEditRestaurantModal(${r.id})">
                        <i class="fa-solid fa-pen"></i> Edit
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="handleDeleteRestaurant(${r.id})">
                        <i class="fa-solid fa-trash-can"></i> Remove
                    </button>
                </div>
            </div>
        `;
        grid.appendChild(card);
    });
}

async function handleAddRestaurantSubmit(event) {
    event.preventDefault();

    const name        = document.getElementById('rest-name').value.trim();
    const cuisine     = document.getElementById('rest-cuisine').value.trim();
    const category    = document.getElementById('rest-category').value;
    const address     = document.getElementById('rest-address').value.trim();
    const hours       = document.getElementById('rest-hours').value.trim();
    const description = document.getElementById('rest-desc').value.trim();
    const image_url   = document.getElementById('rest-image').value.trim() || DEFAULT_FALLBACK_IMAGE;

    if (!name || !cuisine || !address) {
        showToast('Please provide the restaurant name, cuisine, and address.', 'error');
        return;
    }

    const isEdit = editingRestaurantId !== null;
    const submitBtn = event.target.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    try {
        const res = await fetch(`${API_BASE}/restaurants/${isEdit ? 'update' : 'create'}.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                ...(isEdit ? { id: editingRestaurantId } : {}),
                name,
                cuisine,
                category: category || 'International',
                address,
                hours: hours || '12:00 PM - 12:00 AM',
                description: description || 'Freshly opened culinary dining destination at Savouré.',
                image_url
            })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            // update.php answers 404 "no changes made" when nothing was edited
            if (isEdit && /no changes/i.test(data.error || '')) {
                closeAddRestaurantModal();
                showToast('No changes to save.', 'success');
                return;
            }
            showToast(data.error || `Could not ${isEdit ? 'update' : 'create'} restaurant.`, 'error');
            return;
        }

        document.getElementById('add-restaurant-form').reset();
        closeAddRestaurantModal();
        await renderRestaurants(true);
        showToast(isEdit ? `Restaurant "${name}" updated.` : `Restaurant "${name}" created successfully!`, 'success');
    } catch (e) {
        showToast(`Network error ${isEdit ? 'updating' : 'creating'} restaurant.`, 'error');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

async function handleDeleteRestaurant(restId) {
    const rest = cachedRestaurants.find(r => r.id === restId);
    const restName = rest ? rest.name : 'this restaurant';
    if (!confirm(`Are you sure you want to delete "${restName}"? Its menu, tables, reservations and orders will be deleted, and any assigned staff will become unassigned.`)) {
        return;
    }

    try {
        const res = await fetch(`${API_BASE}/restaurants/delete.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ id: restId })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            showToast(data.error || 'Could not delete restaurant.', 'error');
            return;
        }
        await renderRestaurants(true);
        showToast(`"${restName}" has been removed from the directory.`, 'success');
    } catch (e) {
        showToast('Network error deleting restaurant.', 'error');
    }
}

function setRestaurantModalMode(isEdit) {
    const modal = document.getElementById('add-restaurant-modal');
    if (!modal) return;
    const title = modal.querySelector('.modal-title');
    const submit = modal.querySelector('button[type="submit"]');
    if (title) title.textContent = isEdit ? 'Edit Restaurant' : 'Register New Restaurant';
    if (submit) submit.innerHTML = isEdit
        ? '<i class="fa-solid fa-check"></i> Save Changes'
        : '<i class="fa-solid fa-check"></i> Add Restaurant';
}

function openAddRestaurantModal() {
    editingRestaurantId = null;
    const form = document.getElementById('add-restaurant-form');
    if (form) form.reset();
    setRestaurantModalMode(false);
    const modal = document.getElementById('add-restaurant-modal');
    if (modal) modal.classList.add('open');
}

function openEditRestaurantModal(restId) {
    const r = cachedRestaurants.find(x => x.id === restId);
    if (!r) return;
    editingRestaurantId = restId;
    document.getElementById('rest-name').value     = r.name || '';
    document.getElementById('rest-cuisine').value  = r.cuisine || '';
    document.getElementById('rest-category').value = r.category || 'International';
    document.getElementById('rest-address').value  = r.address || '';
    document.getElementById('rest-hours').value    = r.hours || '';
    document.getElementById('rest-image').value    = r.image_url || '';
    document.getElementById('rest-desc').value     = r.description || '';
    setRestaurantModalMode(true);
    const modal = document.getElementById('add-restaurant-modal');
    if (modal) modal.classList.add('open');
}

function closeAddRestaurantModal() {
    const modal = document.getElementById('add-restaurant-modal');
    if (modal) modal.classList.remove('open');
    editingRestaurantId = null;
}

function filterRestaurantsByCuisine(category, btnElement) {
    currentCuisineFilter = category;
    document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
    if (btnElement) btnElement.classList.add('active');
    renderRestaurants(false);
}

function handleRestaurantSearch(query) {
    currentSearchQuery = query;
    renderRestaurants(false);
}

function tickClock() {
    const clk = document.getElementById('clk');
    const clkDate = document.getElementById('clk-date');
    if (clk && clkDate) {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        clk.textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
        clkDate.textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
    }
}

function showToast(message, type = 'success') {
    let zone = document.querySelector('.toast-zone');
    if (!zone) {
        zone = document.createElement('div');
        zone.className = 'toast-zone';
        document.body.appendChild(zone);
    }
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    zone.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('fade-out');
        setTimeout(() => toast.remove(), 300);
    }, 3200);
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

document.addEventListener('DOMContentLoaded', () => {
    setInterval(tickClock, 1000);
    tickClock();

    renderRestaurants(true);

    const form = document.getElementById('add-restaurant-form');
    if (form) {
        form.addEventListener('submit', handleAddRestaurantSubmit);
    }

    const modal = document.getElementById('add-restaurant-modal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeAddRestaurantModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAddRestaurantModal();
    });
});
