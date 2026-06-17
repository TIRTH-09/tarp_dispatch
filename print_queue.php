<?php
/**
 * print_queue.php
 * Fetches all 'warehouse' packets and renders them as A4-formatted
 * sticker sheets. Supports:
 *   • Multiple copies per sticker (JS cloning with canvas→img conversion)
 *   • "Mark as Printed" to clear the queue after printing
 *   • Navigation to both Dashboard and QR Generate
 */
require_once 'config/db.php';

// ── Schema migration: ensure 'printed' exists in the status ENUM ────
// This ALTER TABLE is idempotent — MySQL ignores it if already applied.
try {
    $pdo->exec(
        "ALTER TABLE packets
         MODIFY COLUMN status ENUM('warehouse','printed','dispatched')
         NOT NULL DEFAULT 'warehouse'"
    );
} catch (PDOException $e) {
    // Already updated or DB user lacks ALTER privilege — safe to ignore
}

// ── Handle "Mark as Printed" POST action ────────────────────────────
$mark_success = false;
$mark_count   = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_printed') {
    try {
        $upd = $pdo->exec("UPDATE packets SET status = 'printed' WHERE status = 'warehouse'");
        $mark_count   = (int) $upd;
        $mark_success = true;
    } catch (PDOException $e) {
        $db_error = htmlspecialchars($e->getMessage());
    }
}

// ── Fetch all warehouse packets ──────────────────────────────────────
try {
    $packets = $pdo->query(
        "SELECT id, qr_id, gsm, size, color, created_at
         FROM   packets
         WHERE  status = 'warehouse'
         ORDER  BY created_at ASC"   // ASC: oldest first → sheet order is chronological
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $packets  = [];
    $db_error = $db_error ?? htmlspecialchars($e->getMessage());
}

$total        = count($packets);
$total_sheets = (int) ceil($total / 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Queue — ESSEN Speciality Films</title>
    <meta name="description" content="A4 sticker print queue for ESSEN Speciality Films tarpaulin packets.">

    <!-- qrcode.js (synchronous — must render before JS runs) -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
    /* ═══════════════════════════════════════════════════════════════
       TOKENS & BASE
    ═══════════════════════════════════════════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        --primary:         #4f46e5;
        --primary-dark:    #3730a3;
        --primary-faint:   #eef2ff;
        --danger:          #dc2626;
        --danger-faint:    #fee2e2;
        --success:         #16a34a;
        --success-faint:   #dcfce7;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-400: #9ca3af;
        --gray-500: #6b7280;
        --gray-900: #111827;
        --font-sans: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto,
                     'Helvetica Neue', Arial, sans-serif;
        --font-mono: 'Courier New', 'Lucida Console', monospace;
    }

    body {
        font-family: var(--font-sans);
        background: #f0f0f8;
        color: var(--gray-900);
        -webkit-font-smoothing: antialiased;
        min-height: 100vh;
    }

    a { text-decoration: none; color: inherit; }

    /* ═══════════════════════════════════════════════════════════════
       STICKY ACTION BAR
    ═══════════════════════════════════════════════════════════════ */
    .action-bar {
        position: sticky;
        top: 0;
        z-index: 200;
        background: var(--primary);
        box-shadow: 0 2px 10px rgba(79,70,229,0.35);
        padding: 0.65rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .bar-brand {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-shrink: 0;
    }
    .bar-brand-circle {
        width: 28px; height: 28px;
        background: rgba(255,255,255,0.9);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.68rem; font-weight: 900;
        color: var(--primary); flex-shrink: 0;
    }
    .bar-brand-name {
        font-size: 0.78rem; font-weight: 700;
        color: #fff; letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .bar-controls {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    /* Meta pill */
    .bar-meta {
        font-size: 0.75rem;
        color: rgba(255,255,255,0.65);
        font-weight: 500;
        padding: 0.2rem 0.6rem;
        border-right: 1px solid rgba(255,255,255,0.18);
        margin-right: 0.1rem;
        white-space: nowrap;
    }

    /* Copies control */
    .copies-group {
        display: flex;
        align-items: center;
        gap: 0.35rem;
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.22);
        border-radius: 8px;
        padding: 0.25rem 0.55rem;
    }
    .copies-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: rgba(255,255,255,0.8);
        white-space: nowrap;
    }
    .copies-select {
        background: transparent;
        border: none;
        color: #fff;
        font-size: 0.8rem;
        font-weight: 700;
        font-family: var(--font-sans);
        cursor: pointer;
        outline: none;
        -webkit-appearance: none;
        appearance: none;
        width: 30px;
        text-align: center;
    }
    .copies-select option { background: var(--primary-dark); color: #fff; }

    /* Generic bar button */
    .btn-bar {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 7px;
        padding: 0.38rem 0.8rem;
        cursor: pointer;
        transition: all 0.15s ease;
        border: none;
        white-space: nowrap;
        font-family: var(--font-sans);
    }
    .btn-ghost {
        background: rgba(255,255,255,0.1);
        color: rgba(255,255,255,0.9);
        border: 1.5px solid rgba(255,255,255,0.25);
    }
    .btn-ghost:hover {
        background: rgba(255,255,255,0.2);
        border-color: rgba(255,255,255,0.5);
        transform: translateY(-1px);
    }
    .btn-white {
        background: #fff;
        color: var(--primary);
        box-shadow: 0 1px 4px rgba(0,0,0,0.15);
    }
    .btn-white:hover {
        background: var(--primary-faint);
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0,0,0,0.18);
    }
    .btn-danger-bar {
        background: rgba(220,38,38,0.15);
        color: #fca5a5;
        border: 1.5px solid rgba(220,38,38,0.3);
    }
    .btn-danger-bar:hover {
        background: rgba(220,38,38,0.28);
        border-color: rgba(252,165,165,0.6);
        color: #fff;
        transform: translateY(-1px);
    }

    /* ═══════════════════════════════════════════════════════════════
       FLASH BANNERS (screen only)
    ═══════════════════════════════════════════════════════════════ */
    .flash-banner {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.75rem 1.25rem;
        font-size: 0.875rem;
        font-weight: 500;
        animation: slideDown 0.25s ease;
    }
    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .flash-success-bar { background: var(--success-faint); color: #14532d; border-bottom: 1px solid #86efac; }
    .flash-error-bar   { background: var(--danger-faint);  color: #7f1d1d; border-bottom: 1px solid #fca5a5; }
    .flash-banner .flash-dismiss {
        margin-left: auto;
        background: none; border: none; cursor: pointer;
        color: inherit; opacity: 0.5; font-size: 1rem; line-height: 1;
        transition: opacity 0.15s;
    }
    .flash-banner .flash-dismiss:hover { opacity: 1; }

    /* ═══════════════════════════════════════════════════════════════
       PAGE BODY / LAYOUT
    ═══════════════════════════════════════════════════════════════ */
    .page-body {
        padding: 1.75rem 1.5rem 3rem;
        max-width: 100%;
    }

    .page-title-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
    }
    .page-title-row h1 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary-dark);
    }
    .page-title-row p {
        font-size: 0.8rem;
        color: var(--gray-500);
        margin-top: 0.15rem;
    }
    .hint-text {
        font-size: 0.75rem;
        color: var(--gray-400);
        text-align: right;
        line-height: 1.4;
    }

    /* ── Sheet separator label (screen only) ─── */
    .sheet-label {
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--gray-400);
        margin: 1.5rem 0 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .sheet-label::before, .sheet-label::after {
        content: ''; flex: 1;
        height: 1px; background: var(--gray-200);
    }

    /* ── Sheet card (screen preview) ─── */
    .sticker-sheet {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 16px rgba(0,0,0,0.09), 0 0 0 1px rgba(0,0,0,0.04);
        padding: 8mm;
        width: fit-content;
        max-width: 100%;
        margin: 0 auto 0;
        overflow: hidden;
    }

    .sticker-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 3mm;
    }

    /* ═══════════════════════════════════════════════════════════════
       STICKER CELL
    ═══════════════════════════════════════════════════════════════ */
    .sticker {
        width:  95mm;
        height: 55mm;
        border: 1px dashed var(--gray-200);
        border-radius: 4px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        padding: 3.5mm 3mm 2.5mm;
        overflow: hidden;
        background: #fff;
        position: relative;
    }

    /* Indigo top accent stripe */
    .sticker::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 2.5mm;
        background: linear-gradient(90deg, #4f46e5, #818cf8);
        border-radius: 3px 3px 0 0;
    }

    .sticker-company {
        font-size: 5pt;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--primary);
        text-align: center;
        margin-top: 1.5mm;
        white-space: nowrap;
    }

    .sticker-specs {
        text-align: center;
        line-height: 1.3;
    }
    .sticker-gsm-size {
        font-size: 10.5pt;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: 0.01em;
    }
    .sticker-color-line {
        font-size: 7pt;
        font-weight: 600;
        color: var(--gray-500);
        margin-top: 0.5mm;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .sticker-qr {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        /* qrcode.js generates a canvas + img; ensure both are contained */
    }
    .sticker-qr canvas,
    .sticker-qr img {
        display: block;
        width: 80px !important;
        height: 80px !important;
    }

    .sticker-id {
        font-family: var(--font-mono);
        font-size: 4.5pt;
        color: var(--gray-400);
        text-align: center;
        letter-spacing: 0.04em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        width: 100%;
    }

    .sticker-empty {
        border: 1px dashed var(--gray-100) !important;
        background: var(--gray-100) !important;
    }
    .sticker-empty::before { display: none; }

    /* ═══════════════════════════════════════════════════════════════
       EMPTY STATE
    ═══════════════════════════════════════════════════════════════ */
    .empty-state {
        text-align: center;
        padding: 4rem 1.5rem;
        background: #fff;
        border-radius: 12px;
        max-width: 440px;
        margin: 0 auto;
        box-shadow: 0 2px 16px rgba(0,0,0,0.06);
    }
    .empty-state .empty-icon {
        font-size: 2.75rem;
        opacity: 0.35;
        display: block;
        margin-bottom: 1rem;
    }
    .empty-state h2 {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--gray-900);
        margin-bottom: 0.4rem;
    }
    .empty-state p { font-size: 0.83rem; color: var(--gray-400); line-height: 1.55; }
    .empty-state-actions { display: flex; gap: 0.75rem; justify-content: center; margin-top: 1.25rem; flex-wrap: wrap; }
    .btn-solid {
        display: inline-flex; align-items: center; gap: 0.35rem;
        background: var(--primary); color: #fff;
        font-weight: 600; font-size: 0.83rem;
        padding: 0.5rem 1.1rem; border-radius: 8px;
        transition: opacity 0.15s; border: none; cursor: pointer;
        font-family: var(--font-sans);
    }
    .btn-solid:hover { opacity: 0.88; }
    .btn-outline {
        display: inline-flex; align-items: center; gap: 0.35rem;
        background: #fff; color: var(--gray-700);
        font-weight: 600; font-size: 0.83rem;
        padding: 0.5rem 1.1rem; border-radius: 8px;
        border: 1.5px solid var(--gray-200);
        transition: border-color 0.15s, color 0.15s;
    }
    .btn-outline:hover { border-color: var(--primary); color: var(--primary); }

    /* ── Confirm overlay (Mark as Printed) ───── */
    .overlay {
        display: none;
        position: fixed; inset: 0; z-index: 500;
        background: rgba(0,0,0,0.45);
        align-items: center; justify-content: center;
        padding: 1rem;
    }
    .overlay.active { display: flex; }
    .confirm-box {
        background: #fff;
        border-radius: 14px;
        padding: 2rem;
        max-width: 400px;
        width: 100%;
        box-shadow: 0 8px 32px rgba(0,0,0,0.22);
        text-align: center;
        animation: popIn 0.2s ease;
    }
    @keyframes popIn {
        from { opacity: 0; transform: scale(0.93); }
        to   { opacity: 1; transform: scale(1); }
    }
    .confirm-box .confirm-icon { font-size: 2.5rem; margin-bottom: 0.75rem; display: block; }
    .confirm-box h3 { font-size: 1.05rem; font-weight: 700; color: var(--gray-900); margin-bottom: 0.5rem; }
    .confirm-box p  { font-size: 0.82rem; color: var(--gray-500); line-height: 1.5; margin-bottom: 1.25rem; }
    .confirm-actions { display: flex; gap: 0.65rem; justify-content: center; }
    .btn-cancel {
        flex: 1; background: var(--gray-100); color: var(--gray-700);
        border: none; border-radius: 8px; padding: 0.55rem 1rem;
        font-weight: 600; font-size: 0.83rem; cursor: pointer;
        font-family: var(--font-sans); transition: background 0.15s;
    }
    .btn-cancel:hover { background: var(--gray-200); }
    .btn-confirm-danger {
        flex: 1; background: var(--danger); color: #fff;
        border: none; border-radius: 8px; padding: 0.55rem 1rem;
        font-weight: 600; font-size: 0.83rem; cursor: pointer;
        font-family: var(--font-sans); transition: opacity 0.15s;
    }
    .btn-confirm-danger:hover { opacity: 0.88; }

    /* ═══════════════════════════════════════════════════════════════
       PRINT MEDIA — overrides everything for the physical printer
    ═══════════════════════════════════════════════════════════════ */
    @media print {
        /* Force exact color rendering */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Hide all screen chrome */
        .action-bar,
        .flash-banner,
        .page-title-row,
        .sheet-label,
        .overlay,
        .no-print {
            display: none !important;
        }

        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            width: 210mm;
            height: auto;
        }

        .page-body {
            padding: 0 !important;
            background: #fff !important;
        }

        /* One A4 page per .sticker-sheet */
        .sticker-sheet {
            width: 210mm !important;
            height: 297mm !important;
            padding: 5mm !important;
            margin: 0 !important;
            background: #fff !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            page-break-after: always !important;
            break-after: page !important;
            overflow: hidden !important;
        }

        .sticker-sheet:last-of-type {
            page-break-after: avoid !important;
            break-after: avoid !important;
        }

        /* Exact 2×5 grid inside 200×287mm */
        .sticker-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 2.5mm !important;
            width: 200mm !important;
            height: 287mm !important;
        }

        /* Each sticker cell: exactly fills 2×5 within 200×287mm with 2.5mm gaps */
        /* Width:  (200 - 2.5) / 2  ≈ 98.75mm */
        /* Height: (287 - 4×2.5) / 5 = 55.4mm */
        .sticker {
            width: 98.75mm !important;
            height: 55.4mm !important;
            padding: 2.5mm 3mm 2mm !important;
            border: 0.3pt solid #d1d5db !important;
            border-radius: 2px !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            background: #fff !important;
            overflow: hidden !important;
        }

        .sticker::before {
            height: 1.8mm !important;
            background: linear-gradient(90deg, #4f46e5, #818cf8) !important;
        }

        .sticker-qr canvas,
        .sticker-qr img {
            width: 76px !important;
            height: 76px !important;
        }

        .sticker-empty {
            border: 0.3pt dashed #e5e7eb !important;
            background: #fafafa !important;
        }
        .sticker-empty::before { display: none !important; }

        /* Copy sheets added by JS get same page-break treatment */
        .sticker-sheet-copy {
            page-break-after: always !important;
            break-after: page !important;
        }
        .sticker-sheet-copy:last-of-type {
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
    }
    </style>
</head>
<body>

<!-- ═══════════════════════════════════════════════════════════════
     ACTION BAR — screen only, hidden at print
═══════════════════════════════════════════════════════════════════ -->
<div class="action-bar no-print" id="action-bar">
    <div class="bar-brand">
        <div class="bar-brand-circle">E</div>
        <span class="bar-brand-name">ESSEN Speciality Films</span>
    </div>
    <div class="bar-controls">
        <?php if ($total > 0): ?>
        <!-- Sticker/sheet count -->
        <span class="bar-meta">
            <?= $total ?> sticker<?= $total !== 1 ? 's' : '' ?> &middot; <?= $total_sheets ?> sheet<?= $total_sheets !== 1 ? 's' : '' ?>
        </span>

        <!-- Copies selector -->
        <div class="copies-group" title="How many copies of each sticker to print">
            <span class="copies-label">Copies:</span>
            <select class="copies-select" id="copies-select" aria-label="Copies per sticker">
                <option value="1" selected>1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
            </select>
        </div>
        <?php endif; ?>

        <!-- Navigation buttons — always visible -->
        <a href="index.php" class="btn-bar btn-ghost" id="btn-dashboard">&#x2190; Dashboard</a>
        <a href="generate.php" class="btn-bar btn-ghost" id="btn-generate">+ Generate Stickers</a>

        <?php if ($total > 0): ?>
        <!-- Print -->
        <button class="btn-bar btn-white" id="btn-print" onclick="executePrint()">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.5"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 6 2 18 2 18 9"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <rect x="6" y="14" width="12" height="8"/>
            </svg>
            Print Sheets
        </button>

        <!-- Mark as Printed (clears queue) -->
        <button class="btn-bar btn-danger-bar" id="btn-mark-printed"
                onclick="document.getElementById('confirm-overlay').classList.add('active')"
                title="Mark all queued stickers as printed and clear the queue">
            &#x2713; Mark as Printed
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Flash banners -->
<?php if ($mark_success): ?>
<div class="flash-banner flash-success-bar no-print" id="flash-ok">
    <span>&#x2705; <strong><?= $mark_count ?> sticker<?= $mark_count !== 1 ? 's' : '' ?></strong> marked as printed — queue cleared successfully.</span>
    <button class="flash-dismiss" onclick="this.parentElement.remove()" aria-label="Dismiss">&times;</button>
</div>
<?php endif; ?>
<?php if (isset($db_error)): ?>
<div class="flash-banner flash-error-bar no-print">
    <span>&#x274C; <?= $db_error ?></span>
    <button class="flash-dismiss" onclick="this.parentElement.remove()" aria-label="Dismiss">&times;</button>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════════════
     CONFIRM OVERLAY — "Mark as Printed"
═══════════════════════════════════════════════════════════════════ -->
<div class="overlay no-print" id="confirm-overlay" role="dialog" aria-modal="true"
     aria-labelledby="confirm-title">
    <div class="confirm-box">
        <span class="confirm-icon">&#x1F5A8;</span>
        <h3 id="confirm-title">Mark All Stickers as Printed?</h3>
        <p>
            This will mark all <strong><?= $total ?> sticker<?= $total !== 1 ? 's' : '' ?></strong>
            currently in the queue as <em>printed</em> and clear the queue.<br><br>
            The QR data remains in the database for dispatch scanning.
            This action cannot be undone.
        </p>
        <div class="confirm-actions">
            <button class="btn-cancel" id="btn-cancel-confirm"
                    onclick="document.getElementById('confirm-overlay').classList.remove('active')">
                Cancel
            </button>
            <form method="POST" action="print_queue.php" style="flex:1;display:flex;">
                <input type="hidden" name="action" value="mark_printed">
                <button type="submit" class="btn-confirm-danger" style="width:100%">
                    Yes, Mark as Printed
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     PAGE BODY
═══════════════════════════════════════════════════════════════════ -->
<div class="page-body">

    <!-- Screen-only page header -->
    <div class="page-title-row no-print">
        <div>
            <h1>A4 Print Queue</h1>
            <p>Preview sticker sheets. Use <strong>Copies</strong> to duplicate each sticker before printing.</p>
        </div>
        <?php if ($total > 0): ?>
        <div class="hint-text">
            After printing, click<br>
            <strong>&#x2713; Mark as Printed</strong> to clear the queue.
        </div>
        <?php endif; ?>
    </div>

    <?php if ($total === 0): ?>
    <!-- ── Empty state ──────────────────────────────────────────── -->
    <div class="empty-state no-print">
        <span class="empty-icon">&#x1F4CB;</span>
        <?php if ($mark_success): ?>
        <h2>Queue Cleared!</h2>
        <p>All stickers have been marked as printed.<br>Generate new stickers to start the next batch.</p>
        <?php else: ?>
        <h2>No Stickers in Queue</h2>
        <p>The warehouse queue is empty.<br>Go to QR Generate to add new packet stickers.</p>
        <?php endif; ?>
        <div class="empty-state-actions">
            <a href="generate.php" class="btn-solid">+ Generate Stickers</a>
            <a href="index.php" class="btn-outline">&#x2190; Dashboard</a>
        </div>
    </div>

    <?php else: ?>
    <!-- ═══════════════════════════════════════════════════════════
         STICKER SHEETS — PHP renders the base layout
    ═══════════════════════════════════════════════════════════════ -->
    <div id="sheets-container">
    <?php
    $sheet_num  = 0;
    $in_sheet   = false;
    $on_sheet   = 0;

    foreach ($packets as $i => $pkt):
        if ($i % 10 === 0):
            if ($in_sheet): ?>
                    </div><!-- /.sticker-grid -->
                </div><!-- /.sticker-sheet -->
            <?php endif;
            $sheet_num++;
            $in_sheet = true;
            $on_sheet = 0;
    ?>

        <!-- Sheet divider label (hidden at print) -->
        <div class="sheet-label no-print">Sheet <?= $sheet_num ?> of <?= $total_sheets ?></div>

        <div class="sticker-sheet" data-sheet="<?= $sheet_num ?>">
            <div class="sticker-grid">
    <?php endif;
        $on_sheet++;
    ?>

        <!-- Sticker #<?= $i + 1 ?> -->
        <div class="sticker"
             data-qr="<?= htmlspecialchars($pkt['qr_id']) ?>"
             data-gsm="<?= (int)$pkt['gsm'] ?>"
             data-size="<?= htmlspecialchars($pkt['size']) ?>"
             data-color="<?= htmlspecialchars($pkt['color']) ?>"
             id="sticker-<?= $i ?>">
            <div class="sticker-company">ESSEN Speciality Films</div>
            <div class="sticker-specs">
                <div class="sticker-gsm-size"><?= (int)$pkt['gsm'] ?> GSM &nbsp;|&nbsp; <?= htmlspecialchars($pkt['size']) ?> ft</div>
                <div class="sticker-color-line"><?= htmlspecialchars($pkt['color']) ?></div>
            </div>
            <div class="sticker-qr" id="qr-<?= $i ?>"></div>
            <div class="sticker-id"><?= htmlspecialchars($pkt['qr_id']) ?></div>
        </div>

    <?php endforeach; ?>

    <?php
    // Pad last sheet with empty cells to maintain grid alignment
    if ($in_sheet && $on_sheet < 10):
        for ($e = 0; $e < (10 - $on_sheet); $e++): ?>
        <div class="sticker sticker-empty"></div>
    <?php endfor; endif; ?>

            </div><!-- /.sticker-grid -->
        </div><!-- /.sticker-sheet -->
    </div><!-- /#sheets-container -->

    <?php endif; ?>

</div><!-- /.page-body -->


<!-- ═══════════════════════════════════════════════════════════════
     SCRIPTS
═══════════════════════════════════════════════════════════════════ -->
<script>
(function () {
    'use strict';

    /* ─── 1. Render QR codes on all base stickers ──────────────── */
    var baseStickers = document.querySelectorAll('.sticker[data-qr]');

    baseStickers.forEach(function (sticker, idx) {
        var qrValue  = sticker.getAttribute('data-qr');
        var targetEl = document.getElementById('qr-' + idx);
        if (!targetEl || !qrValue) return;

        try {
            new QRCode(targetEl, {
                text:         qrValue,
                width:        80,
                height:       80,
                colorDark:    '#111827',
                colorLight:   '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        } catch (e) {
            // Fallback: show QR value as text if library fails
            targetEl.textContent = qrValue;
        }
    });

    /* ─── 2. Print with copies ─────────────────────────────────── */
    // Strategy: for each sticker sheet, clone it (copies-1) times.
    // qrcode.js renders to a <canvas> + <img>. Cloned canvases are
    // blank, so we convert each canvas to a data-URL <img> before
    // cloning, then strip the empty canvas from the clone.

    var clonedSheets = [];  // track inserted clones for cleanup

    function convertCanvasToImg(container) {
        var canvases = container.querySelectorAll('canvas');
        canvases.forEach(function (canvas) {
            var img = new Image();
            img.src    = canvas.toDataURL('image/png');
            img.width  = canvas.width;
            img.height = canvas.height;
            img.style.width  = canvas.offsetWidth  + 'px';
            img.style.height = canvas.offsetHeight + 'px';
            canvas.parentNode.replaceChild(img, canvas);
        });
    }

    function removeClones() {
        clonedSheets.forEach(function (el) {
            if (el && el.parentNode) el.parentNode.removeChild(el);
        });
        clonedSheets = [];
    }

    window.executePrint = function () {
        var copies = parseInt(document.getElementById('copies-select').value, 10) || 1;

        removeClones(); // clean up any previous run

        if (copies > 1) {
            var sheets = document.querySelectorAll('#sheets-container .sticker-sheet');

            sheets.forEach(function (sheet) {
                // First, bake all QR canvases in the ORIGINAL sheet into <img> tags
                convertCanvasToImg(sheet);

                for (var c = 1; c < copies; c++) {
                    var clone = sheet.cloneNode(true); // deep clone (canvas already replaced with img)
                    clone.removeAttribute('data-sheet');
                    clone.classList.add('sticker-sheet-copy');
                    // Remove ids from clone to avoid duplicates
                    clone.querySelectorAll('[id]').forEach(function (el) { el.removeAttribute('id'); });
                    sheet.parentNode.insertBefore(clone, sheet.nextSibling);
                    clonedSheets.push(clone);
                }
            });
        }

        window.print();

        // After the print dialog closes, remove clones and restore state
        setTimeout(removeClones, 2000);
    };

    /* ─── 3. Keyboard: close overlay on Escape ─────────────────── */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.getElementById('confirm-overlay').classList.remove('active');
        }
    });

    /* ─── 4. Close overlay on backdrop click ───────────────────── */
    document.getElementById('confirm-overlay').addEventListener('click', function (e) {
        if (e.target === this) this.classList.remove('active');
    });

    /* ─── 5. Auto-dismiss success flash ────────────────────────── */
    var flash = document.getElementById('flash-ok');
    if (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity 0.4s';
            flash.style.opacity    = '0';
            setTimeout(function () { if (flash.parentNode) flash.parentNode.removeChild(flash); }, 450);
        }, 6000);
    }

})();
</script>

</body>
</html>
