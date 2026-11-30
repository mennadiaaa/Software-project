let currentRoleFilter = 'all';
let currentSearchQuery = '';
let cachedRestaurants = [];
let cachedUsers = [];

async function loadRestaurantsList() {
    try {
        const res = await fetch('/Software-project/Backend/api/restaurants/index.php', {
            credentials: 'same-origin'
        });
        if (res.ok) {
            cachedRestaurants = await res.json();
        }
    } catch (e) {
        console.error('Failed to load restaurants:', e);
    }
}

function populateRestaurantDropdowns() {
    const select = document.getElementById('user-restaurant-select');
    if (!select) return;

    select.innerHTML = '<option value="">-- Choose Restaurant --</option>';
    cachedRestaurants.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.name;
        select.appendChild(opt);
    });
}

async function loadUsers() {
    try {
        const res = await fetch('/Software-project/Backend/api/users/index.php', {
            credentials: 'same-origin'
        });
        if (!res.ok) throw new Error('Failed to load users');
        cachedUsers = await res.json();
        return cachedUsers;
    } catch (e) {
        console.error('Error loading users:', e);
        showToast('Could not load users', 'error');
        return [];
    }
}

function updateUserStats(users) {
    const totalEl    = document.getElementById('stat-total-users');
    const staffEl    = document.getElementById('stat-staff-count');
    const customerEl = document.getElementById('stat-customer-count');
    const adminEl    = document.getElementById('stat-admin-count');

    if (totalEl)    totalEl.textContent    = users.length;
    if (staffEl)    staffEl.textContent    = users.filter(u => u.role === 'staff').length;
    if (customerEl) customerEl.textContent = users.filter(u => u.role === 'customer').length;
    if (adminEl)    adminEl.textContent    = users.filter(u => u.role === 'admin').length;
}

async function renderUsersTable(refetch = true) {
    const users = refetch ? await loadUsers() : cachedUsers;
    const tbody = document.getElementById('users-tbody');
    const emptyState = document.getElementById('users-empty-state');
    const tableWrap = document.getElementById('users-table-wrap');

    if (!tbody) return;

    updateUserStats(users);

    const filtered = users.filter(user => {
        const matchesRole = currentRoleFilter === 'all' || user.role === currentRoleFilter;
        const fullName = `${user.first_name} ${user.last_name}`.toLowerCase();
        const q = currentSearchQuery.toLowerCase();
        const matchesSearch = fullName.includes(q) ||
            (user.email && user.email.toLowerCase().includes(q)) ||
            (user.assigned_restaurant && user.assigned_restaurant.toLowerCase().includes(q));
        return matchesRole && matchesSearch;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '';
        if (tableWrap) tableWrap.style.display = 'none';
        if (emptyState) emptyState.style.display = 'block';
        return;
    }

    if (tableWrap) tableWrap.style.display = 'block';
    if (emptyState) emptyState.style.display = 'none';
    tbody.innerHTML = '';

    filtered.forEach(user => {
        const fullName = `${user.first_name} ${user.last_name}`;
        const badgeClass = user.role === 'admin' ? 'badge-admin' : (user.role === 'staff' ? 'badge-staff' : 'badge-customer');

        let restCellHtml = '<span style="color:#999;">—</span>';
        if (user.role === 'staff') {
            const options = cachedRestaurants.map(r =>
                `<option value="${r.id}" ${user.assigned_restaurant === r.name ? 'selected' : ''}>${escapeHtml(r.name)}</option>`
            ).join('');
            restCellHtml = `
                <select class="form-control" style="padding:4px 8px;font-size:.82rem;" onchange="handleAssignRestaurant(${user.id}, this.value)">
                    <option value="">-- Unassigned --</option>
                    ${options}
                </select>`;
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td-name">${escapeHtml(fullName)}</td>
            <td class="td-mono">${escapeHtml(user.email)}</td>
            <td><span class="badge ${badgeClass}">${capitalize(user.role)}</span></td>
            <td>${restCellHtml}</td>
            <td style="text-align:right;">
                <button type="button" class="btn btn-danger btn-sm" onclick="handleDeleteUser(${user.id}, '${escapeHtml(fullName)}')">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

async function handleAssignRestaurant(userId, restaurantId) {
    const user = cachedUsers.find(u => u.id === userId);
    if (!user) return;
    try {
        const res = await fetch('/Software-project/Backend/api/users/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                id: user.id,
                firstName: user.first_name,
                lastName: user.last_name,
                email: user.email,
                role: user.role,
                restaurant_id: restaurantId ? Number(restaurantId) : null
            })
        });
        const data = await res.json();
        if (res.ok && data.success) {
            showToast('Restaurant assignment updated.', 'success');
            await renderUsersTable(true);
        } else {
            showToast(data.error || 'Could not update assignment.', 'error');
        }
    } catch (e) {
        showToast('Network error updating assignment.', 'error');
    }
}

async function handleDeleteUser(userId, userName) {
    if (!confirm(`Are you sure you want to delete "${userName}"? This action cannot be undone.`)) {
        return;
    }

    try {
        const res = await fetch('/Software-project/Backend/api/users/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ id: userId })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            showToast(data.error || 'Could not delete user.', 'error');
            return;
        }
        await renderUsersTable(true);
        showToast(`User "${userName}" has been successfully deleted.`, 'success');
    } catch (e) {
        showToast('Network error deleting user.', 'error');
    }
}

async function handleAddUserSubmit(event) {
    event.preventDefault();

    const firstName = document.getElementById('user-first-name').value.trim();
    const lastName  = document.getElementById('user-last-name').value.trim();
    const email     = document.getElementById('user-email').value.trim();
    const role      = document.getElementById('user-role').value;
    const passInput = document.getElementById('user-password');
    const password  = passInput ? passInput.value : 'Savoure123!';
    const restaurantSelect = document.getElementById('user-restaurant-select');
    const restaurantId = (role === 'staff' && restaurantSelect && restaurantSelect.value)
        ? Number(restaurantSelect.value)
        : null;

    if (!firstName || !lastName || !email) {
        showToast('Please fill in all required fields.', 'error');
        return;
    }

    try {
        const res = await fetch('/Software-project/Backend/api/users/create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                firstName,
                lastName,
                email,
                password,
                role,
                restaurant_id: restaurantId
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            showToast(data.error || 'Could not create user.', 'error');
            return;
        }

        document.getElementById('add-user-form').reset();
        closeAddUserModal();
        await renderUsersTable(true);
        showToast(`User ${firstName} ${lastName} added successfully!`, 'success');
    } catch (e) {
        showToast('Network error creating user.', 'error');
    }
}

function handleRoleChange(selectedRole) {
    const restaurantRow = document.getElementById('form-group-restaurant');
    if (!restaurantRow) return;

    if (selectedRole === 'staff') {
        restaurantRow.style.display = 'block';
    } else {
        restaurantRow.style.display = 'none';
        const restSelect = document.getElementById('user-restaurant-select');
        if (restSelect) restSelect.value = '';
    }
}

function openAddUserModal() {
    populateRestaurantDropdowns();
    const modal = document.getElementById('add-user-modal');
    if (modal) modal.classList.add('open');
    handleRoleChange(document.getElementById('user-role').value);
}

function closeAddUserModal() {
    const modal = document.getElementById('add-user-modal');
    if (modal) modal.classList.remove('open');
}

function filterUsersByRole(role, btnElement) {
    currentRoleFilter = role;
    document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
    if (btnElement) btnElement.classList.add('active');
    renderUsersTable(false);
}

function handleUserSearch(query) {
    currentSearchQuery = query;
    renderUsersTable(false);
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

function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

document.addEventListener('DOMContentLoaded', async () => {
    setInterval(tickClock, 1000);
    tickClock();

    await loadRestaurantsList();
    populateRestaurantDropdowns();
    await renderUsersTable(true);

    const form = document.getElementById('add-user-form');
    if (form) {
        form.addEventListener('submit', handleAddUserSubmit);
    }

    const modal = document.getElementById('add-user-modal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeAddUserModal();
        });
    }
});
