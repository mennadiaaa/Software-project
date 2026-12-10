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
    <title>Reservations · Savouré Staff</title>
    <link rel="stylesheet" href="../styles/staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .res-banner {
            display: flex; align-items: center; gap: 20px;
            background: linear-gradient(135deg, var(--navy), var(--navy-lt));
            border-radius: 14px; padding: 24px 28px;
            color: var(--ivory); margin-bottom: 28px;
            box-shadow: var(--shadow); position: relative; overflow: hidden;
        }
        .res-banner::after { content: '⚜'; position: absolute; right: 24px; top: 50%; transform: translateY(-50%); font-size: 5rem; opacity: .05; }
        .banner-icon { width: 52px; height: 52px; background: rgba(201,169,110,.18); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: var(--gold); flex-shrink: 0; }
        .banner-title { font-family: var(--serif); font-size: 2rem; font-weight: 700; line-height: 1; }
        .banner-sub { font-size: .7rem; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; color: rgba(214,201,182,.6); margin-top: 3px; }
        .banner-stats { display: flex; gap: 28px; margin-left: auto; }
        .b-stat-val { display: block; font-family: var(--serif); font-size: 1.8rem; font-weight: 700; color: var(--gold); line-height: 1; }
        .b-stat-lbl { font-size: .6rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: rgba(214,201,182,.5); }

        .top-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
        .search-wrap { position: relative; }
        .search-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--beige); font-size: .82rem; }
        .search-wrap input { padding: 8px 14px 8px 34px; border: 1.5px solid var(--beige); border-radius: 10px; font-family: var(--sans); font-size: .86rem; outline: none; width: 230px; transition: border-color var(--t); }
        .search-wrap input:focus { border-color: var(--navy); }

        .act-btn { padding: 5px 12px; border-radius: 20px; font-size: .72rem; font-weight: 700; font-family: var(--sans); cursor: pointer; border: 1.5px solid; background: #fff; margin-right: 6px; transition: all .2s; }
        .act-accept  { color: #2e7d32; border-color: #2e7d32; }
        .act-accept:hover  { background: #2e7d32; color: #fff; }
        .act-decline { color: #c62828; border-color: #c62828; }
        .act-decline:hover { background: #c62828; color: #fff; }
        .act-btn:disabled { opacity: .5; cursor: wait; }
    </style>
    <script>const REQUIRED_ROLE = 'staff';</script>
    <script src="../js/guard.js"></script>
</head>
<body>

<div class="shell">
    <?php include __DIR__ . '/../../includes/staff_sidebar.php'; ?>

    <div class="main">
        <header class="topbar">
            <div>
                <div class="page-eyebrow">Guest Scheduling</div>
                <h1 class="page-title">Reservations</h1>
            </div>
            <div class="topbar-right">
                <div class="live-clock" style="text-align:right;">
                    <span class="clock-time" id="clk"></span>
                    <span class="clock-date" id="clk-date"></span>
                </div>
            </div>
        </header>

        <main class="content">

            <div class="res-banner">
                <div class="banner-icon"><i class="fa-solid fa-calendar-check"></i></div>
                <div>
                    <div class="banner-title"><?= date('l, F j') ?></div>
                    <div class="banner-sub">Booking requests · <?= htmlspecialchars($assigned_restaurant) ?>, Cairo</div>
                </div>
                <div class="banner-stats">
                    <div><span class="b-stat-val" id="st-pending">0</span><span class="b-stat-lbl">Waiting</span></div>
                    <div><span class="b-stat-val" style="color:#7FB5E8;" id="st-accepted">0</span><span class="b-stat-lbl">Accepted</span></div>
                    <div><span class="b-stat-val" id="st-covers">0</span><span class="b-stat-lbl">Covers</span></div>
                </div>
            </div>

            <div class="top-bar">
                <div class="filters" style="margin-bottom:0;">
                    <button class="filter-btn active" data-f="all">All</button>
                    <button class="filter-btn" data-f="pending">Waiting</button>
                    <button class="filter-btn" data-f="upcoming">Accepted</button>
                    <button class="filter-btn" data-f="declined">Declined</button>
                    <button class="filter-btn" data-f="cancelled">Cancelled</button>
                </div>
                <div class="search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="search" placeholder="Search guest…">
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Guest</th>
                            <th>Party</th>
                            <th>Seating</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="tbody">
                        <tr><td colspan="9" class="td-muted" style="text-align:center;">Loading…</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="divider" style="margin-top:32px;">⚜</div>
            <p style="text-align:center;font-family:var(--serif);font-size:.88rem;color:var(--beige);font-style:italic;">
                <?= htmlspecialchars($assigned_restaurant) ?>, Cairo, Egypt
            </p>

        </main>
    </div>
</div>

<div class="toast-zone" id="toasts"></div>
<script>
    window.SAVOURE_STAFF_ID = <?= json_encode($staff_id) ?>;
    window.SAVOURE_STAFF_RESTAURANT = <?= json_encode($assigned_restaurant) ?>;
</script>
<script>
(function tick() {
    const d = new Date(), p = n => String(n).padStart(2,'0');
    document.getElementById('clk').textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    document.getElementById('clk-date').textContent = d.toLocaleDateString('en-EG', { weekday:'short', month:'short', day:'numeric' });
    setTimeout(tick, 1000);
})();

const API = '/Software-project/Backend/api/reservations/';
const LABELS = { pending: 'Waiting', upcoming: 'Accepted', declined: 'Declined', cancelled: 'Cancelled' };
const BADGES = { pending: 'badge-pending', upcoming: 'badge-confirmed', declined: 'badge-cancelled', cancelled: 'badge-cancelled' };

let rows = [];
let filter = 'all';
let query = '';

const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function hourLabel(h) { const x = h % 12 === 0 ? 12 : h % 12; return x + ':00 ' + (h >= 12 ? 'PM' : 'AM'); }
function dateLabel(iso) {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
}

async function load() {
    try {
        const res = await fetch(API + 'staff_requests.php', { credentials: 'same-origin' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Failed');
        rows = data;
    } catch (e) {
        document.getElementById('tbody').innerHTML =
            '<tr><td colspan="9" class="td-muted" style="text-align:center;">Could not load reservations.</td></tr>';
        return;
    }
    render();
}

function render() {
    const pending  = rows.filter(r => r.status === 'pending').length;
    const accepted = rows.filter(r => r.status === 'upcoming').length;
    const covers   = rows.filter(r => r.status === 'upcoming').reduce((s, r) => s + Number(r.guests), 0);
    document.getElementById('st-pending').textContent  = pending;
    document.getElementById('st-accepted').textContent = accepted;
    document.getElementById('st-covers').textContent   = covers;

    const q = query.toLowerCase();
    const list = rows.filter(r => {
        const name = ((r.first_name || '') + ' ' + (r.last_name || '')).toLowerCase();
        return (filter === 'all' || r.status === filter) && name.includes(q);
    });

    if (!list.length) {
        document.getElementById('tbody').innerHTML =
            '<tr><td colspan="9" class="td-muted" style="text-align:center;">No reservations to show.</td></tr>';
        return;
    }

    document.getElementById('tbody').innerHTML = list.map(r => {
        const guest = ((r.first_name || '') + ' ' + (r.last_name || '')).trim() || 'Guest';
        const action = r.status === 'pending'
            ? '<button class="act-btn act-accept" data-ref="' + esc(r.ref_code) + '" data-a="accept">Accept</button>' +
              '<button class="act-btn act-decline" data-ref="' + esc(r.ref_code) + '" data-a="decline">Decline</button>'
            : '<span class="td-muted">—</span>';
        return '<tr' + (r.status === 'cancelled' || r.status === 'declined' ? ' style="opacity:.55"' : '') + '>' +
            '<td class="td-muted" style="font-size:.72rem;">' + esc(r.ref_code) + '</td>' +
            '<td>' + esc(dateLabel(r.date)) + '</td>' +
            '<td class="td-mono">' + hourLabel(+r.start_hour) + ' – ' + hourLabel(+r.end_hour) + '</td>' +
            '<td class="td-name">' + esc(guest) + '</td>' +
            '<td>' + esc(r.guests) + '</td>' +
            '<td>' + (r.seating ? esc(r.seating) : '<span class="td-muted">—</span>') + '</td>' +
            '<td>' + (r.notes ? '<span style="font-size:.76rem;font-style:italic;">' + esc(r.notes) + '</span>' : '<span class="td-muted">—</span>') + '</td>' +
            '<td><span class="badge ' + BADGES[r.status] + '">' + LABELS[r.status] + '</span></td>' +
            '<td>' + action + '</td></tr>';
    }).join('');
}

document.getElementById('tbody').addEventListener('click', async e => {
    const btn = e.target.closest('.act-btn');
    if (!btn) return;
    btn.disabled = true;
    try {
        const res = await fetch(API + 'respond.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ref_code: btn.dataset.ref, action: btn.dataset.a })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'Failed');
        const r = rows.find(x => x.ref_code === btn.dataset.ref);
        if (r) r.status = data.status;
        toast(btn.dataset.a === 'accept' ? 'Reservation accepted.' : 'Reservation declined.', 'success');
        render();
    } catch (err) {
        toast(err.message || 'Something went wrong.', 'error');
        btn.disabled = false;
    }
});

document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        filter = this.dataset.f;
        render();
    });
});
document.getElementById('search').addEventListener('input', e => { query = e.target.value; render(); });

function toast(msg, type = '') {
    const z = document.getElementById('toasts');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    z.appendChild(t);
    setTimeout(() => { t.classList.add('fade-out'); setTimeout(() => t.remove(), 300); }, 3800);
}

load();
setInterval(load, 30000);   // refresh every 30s so new requests appear
</script>
</body>
</html>
