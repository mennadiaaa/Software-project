<?php
require_once __DIR__ . '/../../includes/auth_guard.php';
require_role('admin');
?>
<?php
// Determine current restaurant selection from query string (fallback handled in JS)
$initial_restaurant = isset($_GET['restaurant_id']) ? (int)$_GET['restaurant_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management · Savouré Admin</title>
    <link rel="stylesheet" href="../styles/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>const REQUIRED_ROLE = 'admin';</script>
    <script src="../js/guard.js"></script>
    <style>
        .menu-toolbar { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
        .menu-toolbar .form-control { width: auto; min-width: 280px; }
        .menu-toolbar .spacer { flex: 1; }

        .menu-layout { display: grid; grid-template-columns: 320px 1fr; gap: 24px; align-items: start; }
        @media (max-width: 1000px) { .menu-layout { grid-template-columns: 1fr; } }

        .menu-panel { background: #fff; border: 1px solid var(--cream); border-radius: 14px; box-shadow: var(--shadow); overflow: hidden; }
        .menu-panel-head { background: var(--navy); padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; }
        .menu-panel-title { font-family: var(--serif); font-size: 1.1rem; font-weight: 600; color: var(--ivory); }
        .menu-panel-count { background: var(--gold); color: var(--navy-dk); font-size: .62rem; font-weight: 700; padding: 2px 9px; border-radius: 20px; }
        .menu-panel-body { padding: 12px; }

        .sec-row {
            display: flex; align-items: center; gap: 8px;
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
        .sec-row .sec-actions { display: flex; gap: 4px; opacity: 0; transition: opacity var(--t); }
        .sec-row:hover .sec-actions, .sec-row.active .sec-actions { opacity: 1; }
        .sec-row .sec-btn { width: 26px; height: 26px; border-radius: 6px; border: 1px solid var(--beige); background: #fff; color: var(--navy); font-size: .7rem; display: flex; align-items: center; justify-content: center; transition: all var(--t); }
        .sec-row .sec-btn:hover:not(:disabled) { background: var(--cream); border-color: var(--navy); }
        .sec-row .sec-btn:disabled { opacity: .3; cursor: not-allowed; }
        .sec-row .sec-btn.danger:hover:not(:disabled) { background: #FDEAEC; border-color: #8B2635; color: #8B2635; }

        .item-row { display: grid; grid-template-columns: 1fr 120px 140px 140px; gap: 12px; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--cream); }
        .item-row:last-child { border-bottom: none; }
        .item-row:hover { background: var(--ivory); }
        .item-name { font-family: var(--serif); font-size: 1rem; font-weight: 600; color: var(--navy); line-height: 1.2; }
        .item-desc { font-size: .78rem; color: var(--charcoal); opacity: .7; margin-top: 2px; line-height: 1.4; }
        .item-price { font-family: var(--serif); font-size: 1.05rem; font-weight: 700; color: var(--gold-dk); text-align: right; }
        .item-actions { display: flex; gap: 6px; justify-content: flex-end; align-items: center; }
        .item-row.is-unavailable .item-name,
.item-row.is-unavailable .item-desc,
.item-row.is-unavailable .item-price { opacity: .55; }
        .avail-col { text-align: center; }
        .avail-pill { display: inline-flex; align-items: center; justify-content: center; gap: 5px; padding: 3px 10px; border-radius: 20px; font-size: .65rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; cursor: pointer; border: 1.5px solid transparent; transition: all var(--t); }
        .avail-pill.on  { background: #EAF5EF; color: #2D7A5F; border-color: rgba(45,122,95,.3); }
        .avail-pill.off { background: #FDEAEC; color: #8B2635; border-color: rgba(139,38,53,.3); }
    .avail-pill.locked,
.avail-pill:disabled {
    cursor: not-allowed;
    opacity: .85;
}
.avail-pill.locked:hover,
.avail-pill:disabled:hover {
    transform: none;
    box-shadow: none;
}
        .stock-label { font-size: .68rem; font-weight: 700; margin-top: 5px; letter-spacing: .04em; }
        .stock-label.ok   { color: #2D7A5F; }
        .stock-label.low  { color: #A8843E; }
        .stock-label.out  { color: #8B2635; }
        .stock-label.none { color: var(--beige); font-weight: 600; font-style: italic; }

        .item-reorder-btn { width: 26px; height: 26px; border-radius: 6px; border: 1px solid var(--beige); background: #fff; color: var(--navy); font-size: .7rem; display: flex; align-items: center; justify-content: center; transition: all var(--t); }
        .item-reorder-btn:hover:not(:disabled) { background: var(--cream); border-color: var(--navy); }
        .item-reorder-btn:disabled { opacity: .3; cursor: not-allowed; }

        .empty-panel { padding: 40px 20px; text-align: center; color: var(--beige); }
        .empty-panel i { font-size: 1.8rem; opacity: .4; display: block; margin-bottom: 10px; }
        .empty-panel p { font-family: var(--serif); font-style: italic; font-size: .95rem; }

        .item-toolbar { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid var(--cream); background: var(--ivory); }
        .item-toolbar-title { font-family: var(--serif); font-size: 1.1rem; font-weight: 600; color: var(--navy); }
    </style>
</head>
<body>

<div class="shell">
    <?php include '../../includes/admin_sidebar.php'; ?>

    <div class="main">
        <?php include '../../includes/headerAdmin.php'; ?>

        <main class="content">

            <div class="admin-banner">
                <div class="admin-banner-info">
                    <div class="admin-banner-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div>
                        <h2 class="admin-banner-title">Menu Management</h2>
                        <div class="admin-banner-sub">Create and edit restaurant menu sections and dishes</div>
                    </div>
                </div>
            </div>

            <div class="menu-toolbar">
                <label class="form-label" for="rest-picker" style="margin:0;">Restaurant</label>
                <select id="rest-picker" class="form-control"></select>
                <div class="spacer"></div>
                <button type="button" class="btn btn-gold" onclick="openSectionModal()">
                    <i class="fa-solid fa-plus"></i> Add Section
                </button>
            </div>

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
                        <button type="button" class="btn btn-primary btn-sm" onclick="openItemModal()">
                            <i class="fa-solid fa-plus"></i> Add Item
                        </button>
                    </div>
                    <div id="items-list">
                        <div class="empty-panel"><i class="fa-solid fa-utensils"></i><p>Select a section to see its items.</p></div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Section Modal -->
<div class="modal-backdrop" id="section-modal">
    <div class="modal">
        <div class="modal-head">
            <h3 class="modal-title" id="section-modal-title">Add Section</h3>
            <button type="button" class="modal-close" onclick="closeSectionModal()">&times;</button>
        </div>
        <form id="section-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="sec-name">Section Name</label>
                    <input type="text" id="sec-name" class="form-control" maxlength="255" required placeholder="e.g. Starters, Desserts">
                </div>
                <div class="form-group">
                    <label class="form-label" for="sec-icon">Font Awesome Icon (optional)</label>
                    <input type="text" id="sec-icon" class="form-control" maxlength="100" placeholder="e.g. utensils, chef-hat, cake, star">
                    <span class="form-hint">Just the icon name (no "fa-solid " prefix). Leave blank to use the default utensils icon.</span>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" onclick="closeSectionModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="section-submit-btn">Save Section</button>
            </div>
        </form>
    </div>
</div>

<!-- Item Modal -->
<div class="modal-backdrop" id="item-modal">
    <div class="modal">
        <div class="modal-head">
            <h3 class="modal-title" id="item-modal-title">Add Item</h3>
            <button type="button" class="modal-close" onclick="closeItemModal()">&times;</button>
        </div>
        <form id="item-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="item-name">Dish Name</label>
                    <input type="text" id="item-name" class="form-control" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="item-desc">Description (optional)</label>
                    <textarea id="item-desc" class="form-control" rows="3" placeholder="Short description shown on the customer menu"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="item-price">Price (EGP)</label>
                        <input type="number" id="item-price" class="form-control" min="0.01" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="item-avail">Availability</label>
                        <select id="item-avail" class="form-control">
                            <option value="1">Available</option>
                            <option value="0">Hidden</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="item-stock">Stock Quantity (optional)</label>
                        <input type="number" id="item-stock" class="form-control" min="0" step="1" placeholder="Leave blank for unlimited">
                        <span class="form-hint">0 = sold out (hidden from customers). Leave blank for unlimited.</span>
                    </div>
                    <div class="form-group"></div>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" onclick="closeItemModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="item-submit-btn">Save Item</button>
            </div>
        </form>
    </div>
</div>
<div class="toast-zone"></div>

<script>
    window.SAVOURE_INITIAL_RESTAURANT = <?= json_encode($initial_restaurant) ?>;
</script>
<script src="../js/adminMenu.js"></script>
</body>
</html>