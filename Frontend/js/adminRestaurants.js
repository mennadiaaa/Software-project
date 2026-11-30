const DEFAULT_FALLBACK_IMAGE = "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80";

let currentCuisineFilter = 'all';
let currentSearchQuery = '';
let cachedRestaurants = [];
let cachedUsers = [];

async function fetchRestaurantsAndUsers() {
    try {
        const [restRes, usersRes] = await Promise.all([
            fetch('/Software-project/Backend/api/restaurants/index.php', { credentials: 'same-origin' }),
            fetch('/Software-project/Backend/api/users/index.php?role=staff', { credentials: 'same-origin' })
        ]);
        cachedRestaurants = restRes.ok ? await restRes.json() : [];
        cachedUsers = usersRes.ok ? await usersRes.json() : [];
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

    if (totalEl) totalEl.textContent = restaurants.length;
    if (cuisinesEl) cuisinesEl.textContent = categories.size;
    if (staffEl) staffEl.textContent = assignedStaffCount;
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
        const staffCountText = assignedStaff.length === 1 ? '1 Staff Member' : `${assignedStaff.length} Staff Members`;
        const staffNamesText = assignedStaff.length > 0
            ? assignedStaff.map(s => `${s.first_name} ${s.last_name}`).join(', ')
            : 'No staff assigned yet';

        const card = document.createElement('div');
        card.className = 'admin-rest-card';
        card.innerHTML = `
            <div class="admin-rest-img-wrap">
                <img src="${escapeHtml(r.image_url || DEFAULT_FALLBACK_IMAGE)}" alt="${escapeHtml(r.name)}" class="admin-rest-img" onerror="this.src='${DEFAULT_FALLBACK_IMAGE}'">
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
                    <div><i class="fa-solid fa-location-dot"></i> ${escapeHtml(r.address || 'Cairo')}</div>
                    <div><i class="fa-solid fa-clock"></i> ${escapeHtml(r.hours || '12:00 PM - 12:00 AM')}</div>
                    <div><i class="fa-solid fa-users"></i> <strong>${staffCountText}</strong> (${escapeHtml(staffNamesText)})</div>
                </div>
                <div class="admin-rest-actions">
                    <button type="button" class="btn btn-danger btn-sm" onclick="handleDeleteRestaurant(${r.id}, '${escapeHtml(r.name)}')">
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

    try {
        const res = await fetch('/Software-project/Backend/api/restaurants/create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                name,
                cuisine,
                category: category || 'International',
                address,
                hours: hours || '12:00 PM - 12:00 AM',
                description: description || 'Freshly opened culinary dining destination at Savouré.',
                image_url
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            showToast(data.error || 'Could not create restaurant.', 'error');
            return;
        }

        document.getElementById('add-restaurant-form').reset();
        closeAddRestaurantModal();
        await renderRestaurants(true);
        showToast(`Restaurant "${name}" created successfully!`, 'success');
    } catch (e) {
        showToast('Network error creating restaurant.', 'error');
    }
}

async function handleDeleteRestaurant(restId, restName) {
    if (!confirm(`Are you sure you want to delete "${restName}"? Any assigned staff will become unassigned.`)) {
        return;
    }

    try {
        const res = await fetch('/Software-project/Backend/api/restaurants/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ id: restId })
        });
        const data = await res.json();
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

function openAddRestaurantModal() {
    const modal = document.getElementById('add-restaurant-modal');
    if (modal) modal.classList.add('open');
}

function closeAddRestaurantModal() {
    const modal = document.getElementById('add-restaurant-modal');
    if (modal) modal.classList.remove('open');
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
});
