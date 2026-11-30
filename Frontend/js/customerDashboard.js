/**
 * Savouré Customer Dashboard & Restaurant Portal Controller
 * Data sourced from Backend API (no static arrays).
 */

// Flat array of all menu dishes fetched from API, used for recommendations
let ALL_MENU_DISHES = [];

// Restaurants fetched from API
let RESTAURANTS = [];

// Current customer — resolved from session API
function currentCustomerParam() {
    return encodeURIComponent(window.SAVOURE_CUSTOMER || 'guest');
}

/* ---------- Live Clock ---------- */
function tick() {
    const clk     = document.getElementById('clk');
    const clkDate = document.getElementById('clk-date');
    if (clk && clkDate) {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        clk.textContent     = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
        clkDate.textContent = d.toLocaleDateString('en-EG', { weekday: 'short', month: 'short', day: 'numeric' });
    }
}

/* ---------- Rotation logic (unchanged) ---------- */
function getRotatedRecommendations() {
    if (ALL_MENU_DISHES.length === 0) return [];
    const TWO_HOURS_MS  = 1000 * 60 * 60 * 2;
    const timeBlockIndex = Math.floor(Date.now() / TWO_HOURS_MS);
    const numberOfRecs   = 3;
    const selectedDishes = [];
    for (let i = 0; i < numberOfRecs; i++) {
        const index = (timeBlockIndex + i) % ALL_MENU_DISHES.length;
        selectedDishes.push(ALL_MENU_DISHES[index]);
    }
    return selectedDishes;
}

/* ---------- Render Recommendations ---------- */
function renderRecommendations() {
    const grid = document.getElementById('recs-grid');
    if (!grid) return;

    const currentRecs = getRotatedRecommendations();
    grid.innerHTML = '';

    if (currentRecs.length === 0) {
        grid.innerHTML = `<p style="color:#888;font-size:.9rem;">No recommendations available right now.</p>`;
        return;
    }

    currentRecs.forEach(rec => {
        const card    = document.createElement('div');
        card.className = 'rec-card';
        const menuUrl  = `menu.php?restaurant=${encodeURIComponent(rec.restaurant)}&customer=${currentCustomerParam()}`;
        card.innerHTML = `
            <div>
                <span class="rec-tag">${rec.restaurant}</span>
                <h3 class="rec-title">${rec.dish}</h3>
                <p class="rec-desc">${rec.description}</p>
            </div>
            <div class="rec-footer">
                <span class="rec-price">${rec.price}</span>
                <button class="rec-btn" onclick="window.location.href='${menuUrl}'">Order Now</button>
            </div>
        `;
        grid.appendChild(card);
    });
}

/* ---------- Render Restaurant Cards ---------- */
function renderRestaurantCards(restaurants) {
    const grid = document.getElementById('restaurants-grid');
    if (!grid) return;

    const filterCategory = grid.getAttribute('data-category');
    const listToRender   = filterCategory
        ? restaurants.filter(r => r.category.toLowerCase() === filterCategory.toLowerCase())
        : restaurants;

    grid.innerHTML = '';

    if (listToRender.length === 0) {
        grid.innerHTML = `<p style="grid-column:1/-1;color:#888;font-size:.9rem;">No restaurants available in this category.</p>`;
        return;
    }

    listToRender.forEach(rest => {
        const card      = document.createElement('div');
        card.className   = 'rest-card';
        const custParam  = currentCustomerParam();
        // Support both 'image' (legacy) and 'image_url' (API)
        const imgSrc     = rest.image_url || rest.image || '';
        card.innerHTML = `
            <div class="rest-img-wrapper">
                <img src="${imgSrc}" alt="${rest.name}" class="rest-img">
                <span class="rest-cuisine-badge">${rest.cuisine}</span>
            </div>
            <div class="rest-body">
                <div>
                    <h3 class="rest-title">${rest.name}</h3>
                    <p class="rest-desc">${rest.description}</p>
                </div>
                <div>
                    <div class="rest-info-row">
                        <div class="rest-info-item">
                            <i class="fa-solid fa-clock"></i>
                            <span>${rest.hours}</span>
                        </div>
                        <div class="rest-info-item">
                            <i class="fa-solid fa-star"></i>
                            <span>${rest.rating}</span>
                        </div>
                    </div>
                    <div class="rest-footer">
                        <a href="menu.php?restaurant=${encodeURIComponent(rest.name)}&customer=${custParam}" class="btn-rest btn-rest-outline">View Menu</a>
                        <a href="Reservation.php?restaurant=${encodeURIComponent(rest.name)}&customer=${custParam}" class="btn-rest btn-rest-primary">Reserve Table</a>
                    </div>
                </div>
            </div>
        `;
        grid.appendChild(card);
    });
}

/* ---------- Load restaurants from API ---------- */
async function loadRestaurants() {
    const grid = document.getElementById('restaurants-grid');
    try {
        const res  = await fetch('/Software-project/Backend/api/restaurants/index.php');
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        RESTAURANTS = data;
        renderRestaurantCards(RESTAURANTS);
    } catch (err) {
        console.error('Failed to load restaurants:', err);
        if (grid) {
            grid.innerHTML = `<p style="grid-column:1/-1;color:#c0392b;font-size:.9rem;">Could not load restaurants. Please try again later.</p>`;
        }
    }
}

/* ---------- Load menu dishes for recommendations ---------- */
async function loadMenuDishes() {
    try {
        const [m1, m2, m3] = await Promise.all([
            fetch('/Software-project/Backend/api/menu/get.php?restaurant_id=1').then(r => r.ok ? r.json() : null),
            fetch('/Software-project/Backend/api/menu/get.php?restaurant_id=2').then(r => r.ok ? r.json() : null),
            fetch('/Software-project/Backend/api/menu/get.php?restaurant_id=3').then(r => r.ok ? r.json() : null),
        ]);

        const flat = [];
        [m1, m2, m3].forEach(menuData => {
            if (!menuData || !menuData.sections) return;
            menuData.sections.forEach(section => {
                section.items.forEach(item => {
                    flat.push({
                        restaurant:  menuData.restaurant_name,
                        dish:        item.name,
                        description: item.description,
                        price:       item.price.toLocaleString() + ' EGP',
                    });
                });
            });
        });

        ALL_MENU_DISHES = flat;
        renderRecommendations();
    } catch (err) {
        console.error('Failed to load menu dishes for recommendations:', err);
        renderRecommendations(); // renders empty state gracefully
    }
}

/* ---------- Load session customer ---------- */
async function loadSession() {
    try {
        const res  = await fetch('/Software-project/Backend/api/auth/session.php');
        const data = await res.json();
        if (data && data.authenticated && data.name) {
            window.SAVOURE_CUSTOMER = data.name;
        }
    } catch (err) {
        // non-fatal
    }
}

/* ---------- Unified Init ---------- */
document.addEventListener('DOMContentLoaded', async () => {
    tick();
    setInterval(tick, 1000);

    await loadSession();

    // Load restaurants and menu dishes in parallel
    await Promise.all([loadRestaurants(), loadMenuDishes()]);

    // Re-render recommendations when the 2-hour window shifts
    setInterval(renderRecommendations, 60000);
});
