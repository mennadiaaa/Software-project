<?php
require_once __DIR__ . '/../../includes/auth_guard.php';
require_role('staff');
?>
<?php
require_once __DIR__ . '/../../includes/staff_context.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tables · Savouré Staff</title>
    <link rel="stylesheet" href="../styles/staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
        <script>const REQUIRED_ROLE = 'staff';</script>
    <script src="../js/guard.js"></script>

</head>
<body>

<div class="shell">
    <?php include __DIR__ . '/../../includes/staff_sidebar.php'; ?>


    <div class="main">
        <header class="topbar">
            <div>
                <div class="page-eyebrow"><?= htmlspecialchars($assigned_restaurant) ?> · Floor Management</div>
                <h1 class="page-title">Manage Tables</h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-free"><span id="cnt-free">0</span> Free</span>
                <span class="badge badge-reserved"><span id="cnt-res">0</span> Reserved</span>
                <span class="badge badge-occupied"><span id="cnt-occ">0</span> Occupied</span>
                <div class="topbar-divider"></div>
                <div class="live-clock" style="text-align:right;">
                    <span class="clock-time" id="clk"></span>
                    <span class="clock-date" id="clk-date"></span>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="filters">
                <button class="filter-btn active" data-f="all">All Tables</button>
                <button class="filter-btn" data-f="free">Free</button>
                <button class="filter-btn" data-f="reserved">Reserved</button>
                <button class="filter-btn" data-f="occupied">Occupied</button>
            </div>

            <div class="floor-grid" id="grid"><p class="td-muted">Loading tables…</p></div>
        </main>
    </div>
</div>

<div class="modal-backdrop" id="modal">
    <div class="modal">
        <div class="modal-head">
            <h2 class="modal-title">Update Table <span id="m-num"></span></h2>
            <button class="modal-close" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Status</label>
                <div class="status-radios">
                    <input type="radio" name="st" id="r-free"     class="status-radio" value="free">
                    <label for="r-free"     class="status-radio-label"><i class="fa-solid fa-check-circle"></i> Free</label>
                    <input type="radio" name="st" id="r-reserved" class="status-radio" value="reserved">
                    <label for="r-reserved" class="status-radio-label"><i class="fa-solid fa-clock"></i> Reserved</label>
                    <input type="radio" name="st" id="r-occupied" class="status-radio" value="occupied">
                    <label for="r-occupied" class="status-radio-label"><i class="fa-solid fa-users"></i> Occupied</label>
                </div>
            </div>
            <div class="form-group" id="guest-field">
                <label class="form-label" for="m-guest">Guest Name</label>
                <input type="text" id="m-guest" class="form-control" placeholder="e.g. Hassan, Ahmed">
            </div>
            <div class="form-group">
                <label class="form-label" for="m-note">Note <span style="font-weight:400;text-transform:none;font-size:.78rem;color:var(--beige);">(optional)</span></label>
                <input type="text" id="m-note" class="form-control" placeholder="Allergies, special setup, etc.">
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="saveTable()"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </div>
    </div>
</div>

<div class="toast-zone" id="toasts"></div>
<script>
    window.SAVOURE_STAFF_ID = <?= json_encode($staff_id) ?>;
    window.SAVOURE_STAFF_RESTAURANT = <?= json_encode($assigned_restaurant) ?>;
</script>
<script>
const API = '/Software-project/Backend/api/tables/';
const ICONS  = { free: 'check-circle', reserved: 'clock', occupied: 'users' };
const COLORS = { free: '#2D7A5F', reserved: '#A8843E', occupied: '#8B2635' };

let tables = [];
let currentTable = null;
let filter = 'all';

const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

(function tick() {
    const d = new Date(), p = n => String(n).padStart(2,'0');
    document.getElementById('clk').textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    document.getElementById('clk-date').textContent = d.toLocaleDateString('en-EG', { weekday:'short', month:'short', day:'numeric' });
    setTimeout(tick, 1000);
})();

async function load() {
    try {
        const res = await fetch(API + 'list.php', { credentials: 'same-origin' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Failed');
        tables = data.tables;
    } catch (e) {
        document.getElementById('grid').innerHTML = '<p class="td-muted">Could not load tables.</p>';
        return;
    }
    render();
}

function render() {
    document.getElementById('grid').innerHTML = tables.map(t => `
        <div class="table-card ${t.status}" id="tc-${t.table_number}" data-status="${t.status}" data-n="${t.table_number}"
             style="${filter === 'all' || filter === t.status ? '' : 'display:none'}">
            <div style="position:absolute;top:8px;right:10px;font-size:.72rem;">
                <i class="fa-solid fa-${ICONS[t.status]}" style="color:${COLORS[t.status]};"></i>
            </div>
            <div class="tc-num">${t.table_number}</div>
            <div class="tc-seats"><i class="fa-solid fa-chair" style="margin-right:3px;"></i>${t.seats} seats</div>
            <span class="badge badge-${t.status}" style="margin:6px auto;">${t.status.charAt(0).toUpperCase() + t.status.slice(1)}</span>
            ${t.guest_name ? `<div class="tc-guest"><i class="fa-solid fa-user" style="font-size:.6rem;margin-right:3px;"></i>${esc(t.guest_name)}</div>` : ''}
            <div style="margin-top:12px;">
                <button class="btn btn-ghost btn-sm" style="width:100%;" data-edit="${t.table_number}">
                    <i class="fa-solid fa-pen"></i> Update
                </button>
            </div>
        </div>`).join('') || '<p class="td-muted">No tables set up for this restaurant.</p>';
    updateCounts();
}

function updateCounts() {
    const c = { free:0, reserved:0, occupied:0 };
    tables.forEach(t => c[t.status]++);
    document.getElementById('cnt-free').textContent = c.free;
    document.getElementById('cnt-res').textContent  = c.reserved;
    document.getElementById('cnt-occ').textContent  = c.occupied;
}

document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        filter = this.dataset.f;
        render();
    });
});

document.getElementById('grid').addEventListener('click', e => {
    const b = e.target.closest('[data-edit]');
    if (b) openModal(Number(b.dataset.edit));
});

function openModal(n) {
    const t = tables.find(x => x.table_number === n);
    if (!t) return;
    currentTable = n;
    document.getElementById('m-num').textContent = n;
    document.getElementById('m-guest').value = t.guest_name || '';
    document.getElementById('m-note').value  = t.note || '';
    document.getElementById(`r-${t.status}`).checked = true;
    toggleGuest(t.status);
    document.getElementById('modal').classList.add('open');
}

function closeModal() { document.getElementById('modal').classList.remove('open'); }
function toggleGuest(st) { document.getElementById('guest-field').style.display = st === 'free' ? 'none' : ''; }

document.querySelectorAll('input[name="st"]').forEach(r => r.addEventListener('change', () => toggleGuest(r.value)));
document.getElementById('modal').addEventListener('click', e => { if (e.target === e.currentTarget) closeModal(); });

async function saveTable() {
    const st = document.querySelector('input[name="st"]:checked')?.value;
    if (!st) return toast('Please select a status.', 'error');

    try {
        const res = await fetch(API + 'update.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                table_number: currentTable,
                status: st,
                guest_name: document.getElementById('m-guest').value.trim(),
                note: document.getElementById('m-note').value.trim()
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'Failed');

        const t = tables.find(x => x.table_number === currentTable);
        Object.assign(t, data.table);
        render();
        closeModal();
        toast(`Table ${currentTable} updated to ${st}.`, 'success');
    } catch (err) {
        toast(err.message || 'Something went wrong.', 'error');
    }
}

function toast(msg, type='') {
    const z = document.getElementById('toasts');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    z.appendChild(t);
    setTimeout(() => { t.classList.add('fade-out'); setTimeout(() => t.remove(), 300); }, 3500);
}

load();
setInterval(() => { if (!document.getElementById('modal').classList.contains('open')) load(); }, 20000);
</script>
</body>
</html>