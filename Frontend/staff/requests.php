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
    <title>Requests · Savouré Staff</title>
    <link rel="stylesheet" href="../styles/staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .tabs { display: flex; background: #fff; border: 1px solid var(--cream); border-radius: 12px; padding: 4px; width: fit-content; margin-bottom: 24px; gap: 4px; }
        .tab { padding: 7px 20px; border-radius: 9px; font-size: .76rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; cursor: pointer; transition: all var(--t); color: var(--charcoal); border: none; background: none; display: flex; align-items: center; gap: 7px; }
        .tab.active { background: var(--navy); color: var(--ivory); }
        .tab-badge { background: var(--gold); color: var(--navy-dk); font-size: .6rem; font-weight: 700; padding: 1px 6px; border-radius: 10px; }
        .tab.active .tab-badge { background: rgba(201,169,110,.35); color: rgba(214,201,182,.9); }
        .reqs { max-width: 760px; }

        /* empty / loading state */
        .req-empty { text-align: center; padding: 64px 24px; color: var(--beige); background: #fff; border: 1px dashed var(--beige); border-radius: 14px; }
        .req-empty i { font-size: 2.2rem; color: var(--gold); opacity: .8; margin-bottom: 14px; display: block; }
        .req-empty p { font-family: var(--serif); font-size: 1.15rem; font-style: italic; color: var(--charcoal); margin: 0; }
        .req-empty small { display: block; margin-top: 6px; font-size: .78rem; color: var(--beige); }

        /* request cards */
        .req-card { background: #fff; border: 1px solid var(--cream); border-left: 4px solid var(--gold); border-radius: 14px; padding: 20px 22px; margin-bottom: 16px; box-shadow: var(--shadow); }
        .req-card.answered { border-left-color: #2D7A5F; }
        .req-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
        .req-guest { font-family: var(--serif); font-size: 1.25rem; font-weight: 700; color: var(--navy); line-height: 1.1; }
        .req-ref { font-size: .68rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--beige); margin-top: 3px; }
        .req-meta { display: flex; flex-wrap: wrap; gap: 8px 16px; font-size: .78rem; color: var(--charcoal); margin-bottom: 14px; }
        .req-meta span { display: inline-flex; align-items: center; gap: 6px; }
        .req-meta i { color: var(--gold); font-size: .72rem; }
        .req-msg { background: var(--ivory, #f8f4ec); border-radius: 10px; padding: 12px 14px; font-size: .9rem; line-height: 1.5; color: var(--charcoal); font-style: italic; margin-bottom: 14px; word-break: break-word; }
        .req-reply-label { font-size: .64rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #2D7A5F; margin-bottom: 5px; }
        .req-reply-text { font-size: .86rem; line-height: 1.5; color: var(--charcoal); border-top: 1px solid var(--cream); padding-top: 10px; word-break: break-word; }
        .req-form { display: flex; gap: 10px; align-items: flex-end; border-top: 1px solid var(--cream); padding-top: 14px; }
        .req-form textarea { flex: 1; min-height: 44px; max-height: 140px; resize: vertical; padding: 10px 12px; border: 1.5px solid var(--beige); border-radius: 10px; font-family: var(--sans); font-size: .86rem; outline: none; transition: border-color var(--t); }
        .req-form textarea:focus { border-color: var(--navy); }
        .req-form .btn:disabled { opacity: .5; cursor: wait; }
        @media (max-width: 600px) { .req-form { flex-direction: column; align-items: stretch; } .req-head { flex-direction: column; } }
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
                <div class="page-eyebrow"><span id="rest-name"></span> · Guest Relations</div>
                <h1 class="page-title">Special Requests</h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-pending"><span id="pending-count">0</span> Pending</span>
                <div class="topbar-divider"></div>
                <div class="live-clock" style="text-align:right;">
                    <span class="clock-time" id="clk"></span>
                    <span class="clock-date" id="clk-date"></span>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="tabs">
                <button class="tab active" data-tab="all">
                    <i class="fa-solid fa-inbox"></i> All <span class="tab-badge" id="tb-all">0</span>
                </button>
                <button class="tab" data-tab="pending">
                    <i class="fa-solid fa-hourglass-half"></i> Pending <span class="tab-badge" id="tb-pending">0</span>
                </button>
                <button class="tab" data-tab="answered">
                    <i class="fa-solid fa-check-double"></i> Answered <span class="tab-badge" id="tb-answered">0</span>
                </button>
            </div>

            <div class="reqs" id="reqs-list"></div>
        </main>
    </div>
</div>

<div class="toast-zone" id="toasts"></div>
<script src="../js/staffRequests.js"></script>
</body>
</html>
