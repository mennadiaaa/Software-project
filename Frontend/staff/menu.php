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
    <title>Menu · Savouré Staff</title>
    <link rel="stylesheet" href="../styles/staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .menu-layout { display: grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start; }
        @media (max-width: 1000px) { .menu-layout { grid-template-columns: 1fr; } }

        .menu-panel { background: #fff; border: 1px solid var(--cream); border-radius: 14px; box-shadow: var(--shadow); overflow: hidden; }
        .menu-panel-head { background: var(--navy); padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; }
        .menu-panel-title { font-family: var(--serif); font-size: 1.1rem; font-weight: 600; color: var(--ivory); }
        .menu-panel-count { background: var(--gold); color: var(--navy-dk); font-size: .62rem; font-weight: 700; padding: 2px 9px; border-radius: 20px; }
        .menu-panel-body { padding: 12px; }

        .sec-row {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 10px;
            border: 1.5px solid transparent;
            cursor: pointer; transition: all var(--t);
            margin-bottom: 4px;
        }
        .sec-row:hover { background: var(--ivory); border-color: var(--cream); }
        .sec-row.active { background: var(--ivory); border-color: var(--gold); }
        .sec-row .sec-icon { width: 32px; height: 32px; border-radius: 8px; background: var(--cream); color: var(--navy); display: flex; align-items: center; justify-content: center; font-size: .85rem; flex-shrink: 0; }
        .sec-row.active .sec-icon { background: var(--navy); color: var(--gold); }
        .sec-row .sec-main { flex: 1; min-width: 0; }
        .sec-row .sec-name { font-family: var(--serif); font-size: 1rem; font-weight: 600; color: var(--navy); line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sec-row .sec-meta { font-size: .68rem; color: var(--charcoal); opacity: .55; }

       .item-row { display: grid; grid-template-columns: 1fr 130px 140px; gap: 12px; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--cream); }
        .item-row:last-child { border-bottom: none; }
        .item-row:hover { background: var(--ivory); }
        .item-row.is-hidden .item-name,
        .item-row.is-hidden .item-desc,
        .item-row.is-hidden .item-price { opacity: .45; }
        .item-name { font-family: var(--serif); font-size: 1rem; font-weight: 600; color: var(--navy); line-height: 1.2; }
        .item-desc { font-size: .78rem; color: var(--charcoal); opacity: .7; margin-top: 2px; line-height: 1.4; }
        .item-price { font-family: var(--serif); font-size: 1.05rem; font-weight: 700; color: var(--gold-dk); text-align: right; }

       .avail-pill { display: inline-flex; align-items: center; justify-content: center; gap: 5px; padding: 4px 12px; border-radius: 20px; font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; border: 1.5px solid transparent; white-space: nowrap; }
        .avail-pill.on  { background: #EAF5EF; color: #2D7A5F; border-color: rgba(45,122,95,.3); }
        .avail-pill.off { background: #FDEAEC; color: #8B2635; border-color: rgba(139,38,53,.3); }

        .empty-panel { padding: 40px 20px; text-align: center; color: var(--beige); }
        .empty-panel i { font-size: 1.8rem; opacity: .4; display: block; margin-bottom: 10px; }
        .empty-panel p { font-family: var(--serif); font-style: italic; font-size: .95rem; }

        .item-toolbar { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid var(--cream); background: var(--ivory); }
        .item-toolbar-title { font-family: var(--serif); font-size: 1.1rem; font-weight: 600; color: var(--navy); }
        .item-toolbar-note { font-size: .68rem; color: var(--charcoal); opacity: .6; letter-spacing: .04em; text-transform: uppercase; font-weight: 600; }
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
                <div class="page-eyebrow"><span id="rest-name"><?= htmlspecialchars($assigned_restaurant) ?></span> · Menu</div>
                <h1 class="page-title">Menu Preview</h1>
            </div>
            <div class="topbar-right">
                <div class="live-clock" style="text-align:right;">
                    <span class="clock-time" id="clk"></span>
                    <span class="clock-date" id="clk-date"></span>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="menu-layout">
                <div class="menu-panel">
                    <div class="menu-panel-head">
                        <span class="menu-panel-title">Sections</span>
                        <span class="menu-panel-count" id="sec-count">0</span>
                    </div>
                    <div class="menu-panel-body" id="sections-list">
                        <div class="empty-panel"><i class="fa-solid fa-layer-group"></i><p>Loading…</p></div>
                    </div>
                </div>

                <div class="menu-panel">
                    <div class="menu-panel-head">
                        <span class="menu-panel-title" id="items-panel-title">Items</span>
                        <span class="menu-panel-count" id="item-count">0</span>
                    </div>
                    <div class="item-toolbar" id="item-toolbar" style="display:none;">
                        <span class="item-toolbar-title" id="item-toolbar-title"></span>
                        <span class="item-toolbar-note"><i class="fa-solid fa-eye"></i> Read-only</span>
                    </div>
                    <div id="items-list">
                        <div class="empty-panel"><i class="fa-solid fa-utensils"></i><p>Select a section to see its items.</p></div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="toast-zone" id="toasts"></div>
<script src="../js/staffMenu.js"></script>
</body>
</html>