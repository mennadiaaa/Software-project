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
    <title>Orders · Savouré Staff</title>
    <link rel="stylesheet" href="../styles/staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .orders-grid { display: grid; grid-template-columns: 1fr 1.35fr; gap: 24px; align-items: start; }
        @media (max-width: 1100px) { .orders-grid { grid-template-columns: 1fr; } }

        .btn-preparing { background: #B5860D; color: #fff; }
        .btn-preparing:hover { background: #9A7210; transform: translateY(-1px); }
        .btn-ready     { background: #0D7377; color: #fff; }
        .btn-ready:hover { background: #0a5d61; transform: translateY(-1px); }

        .served-msg { display: flex; align-items: center; gap: 8px; color: #2D7A5F; font-size: .82rem; font-weight: 700; }
        .empty-panel { padding: 40px; text-align: center; color: var(--beige); }
        .empty-panel i { font-size: 1.8rem; opacity: .4; display: block; margin-bottom: 10px; }

        .preorder-panel { grid-column: 1 / -1; margin-top: 8px; }
        .preorder-panel .card-head { background: linear-gradient(135deg, #A8843E, #C9A96E); }
        .preorder-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; padding: 20px; }
        @media (max-width: 700px) { .preorder-grid { grid-template-columns: 1fr; } }

        .preorder-card {
            background: #fff; border: 1px solid var(--cream); border-left: 4px solid var(--gold);
            border-radius: 12px; padding: 16px 18px;
            box-shadow: 0 2px 10px rgba(31,42,68,.06);
            display: flex; flex-direction: column; gap: 10px;
            transition: all var(--t);
        }
        .preorder-card:hover { box-shadow: 0 6px 20px rgba(31,42,68,.1); transform: translateY(-2px); }
        .preorder-card.dinein  { border-left-color: #4F46E5; }
        .preorder-card.pickup  { border-left-color: #2D7A5F; }

        .po-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .po-id { font-family: var(--serif); font-size: 1rem; font-weight: 700; color: var(--navy); }
        .po-type-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 9px; border-radius: 20px;
            font-size: .6rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
        }
        .po-type-badge.pickup { background: #EAF5EF; color: #2D7A5F; }
        .po-type-badge.dinein { background: #EEF2FF; color: #4F46E5; }

        .po-meta { font-size: .72rem; color: var(--charcoal); opacity: .7; display: flex; flex-wrap: wrap; gap: 10px; }
        .po-meta i { color: var(--beige); margin-right: 3px; }

        .po-items { font-size: .78rem; padding: 8px 0; border-top: 1px solid var(--cream); border-bottom: 1px solid var(--cream); }
        .po-item { display: flex; justify-content: space-between; padding: 3px 0; gap: 8px; }
        .po-item .qty { font-weight: 700; color: var(--navy); min-width: 22px; }
        .po-item .nm  { flex: 1; color: var(--charcoal); }
        .po-item .pr  { color: var(--navy); font-weight: 600; font-size: .76rem; white-space: nowrap; }

        .po-notes { font-size: .74rem; font-style: italic; color: var(--charcoal); opacity: .75; background: var(--ivory); padding: 8px 10px; border-radius: 6px; }

        .po-total { display: flex; justify-content: space-between; align-items: center; padding-top: 4px; }
        .po-total-lbl { font-size: .66rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--beige); }
        .po-total-val { font-family: var(--serif); font-size: 1.15rem; font-weight: 700; color: var(--navy); }

        .po-actions { display: flex; gap: 8px; margin-top: 4px; }
        .po-actions .btn { flex: 1; justify-content: center; }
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
                <div class="page-eyebrow"><span id="rest-name"></span> · Kitchen Pipeline</div>
                <h1 class="page-title">Order Management</h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-new"><span id="new-count">0</span> New</span>
                <div class="topbar-divider"></div>
                <div class="live-clock" style="text-align:right;">
                    <span class="clock-time" id="clk"></span>
                    <span class="clock-date" id="clk-date"></span>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="orders-grid">

                <div class="card">
                    <div class="card-head">
                        <span class="card-head-title">
                            <i class="fa-solid fa-circle-exclamation" style="color:var(--gold);margin-right:6px;"></i>Incoming
                        </span>
                        <span class="card-count" id="in-count">0</span>
                    </div>
                    <div id="in-list"></div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <span class="card-head-title">
                            <i class="fa-solid fa-fire-flame-curved" style="color:var(--gold);margin-right:6px;"></i>Active
                        </span>
                        <span class="card-count" id="act-count">0</span>
                    </div>
                    <div id="act-list"></div>
                </div>

                <div class="preorder-panel">
                    <div class="card">
                        <div class="card-head">
                            <span class="card-head-title">
                                <i class="fa-solid fa-bag-shopping" style="color:var(--navy-dk);margin-right:6px;"></i>
                                Customer Pre-Orders
                            </span>
                            <span class="card-count" id="pre-count">0</span>
                        </div>
                        <div class="preorder-grid" id="preorder-list">
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

<div class="toast-zone" id="toasts"></div>

<script>
(function tick() {
    const d = new Date(), p = n => String(n).padStart(2,'0');
    document.getElementById('clk').textContent = `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
    document.getElementById('clk-date').textContent = d.toLocaleDateString('en-EG', { weekday:'short', month:'short', day:'numeric' });
    setTimeout(tick, 1000);
})();

function toast(msg, type='') {
    const z = document.getElementById('toasts');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    z.appendChild(t);
    setTimeout(() => { t.classList.add('fade-out'); setTimeout(() => t.remove(), 300); }, 3800);
}
</script>
<script src="../js/staffPreorders.js"></script>
</body>
</html>
