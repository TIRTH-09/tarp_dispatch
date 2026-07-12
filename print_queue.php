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

// ── Handle "Mark as Printed" POST action ────────────────────────────
$mark_success = false;
$mark_count   = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_printed') {
    try {
        $upd = $pdo->exec("UPDATE packets SET printed_at = NOW() WHERE status = 'production' AND printed_at IS NULL");
        $mark_count   = (int) $upd;
        $mark_success = true;
    } catch (PDOException $e) {
        $db_error = htmlspecialchars($e->getMessage());
    }
}

// ── Fetch all unprinted production packets ──────────────────────────
try {
    $packets = $pdo->query(
        "SELECT id, qr_id, gsm, size, color, category, brand, created_at
         FROM   packets
         WHERE  status = 'production' AND printed_at IS NULL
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
        width: 98.75mm;
        height: 55.4mm;
        border: 1px dashed var(--gray-200);
        border-radius: 4px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 2.5mm 3mm 2.5mm;
        overflow: hidden;
        background: #fff;
        position: relative;
    }

    /* Top company bar */
    .sticker-company-bar {
        width: 100%;
        text-align: center;
        border-bottom: 0.5pt solid #111827;
        padding-bottom: 1mm;
        margin-bottom: 1.5mm;
        flex-shrink: 0;
    }
    .sticker-company-name {
        font-size: 8pt;
        font-weight: 800;
        letter-spacing: 0.04em;
        color: #111827;
        text-transform: uppercase;
        font-family: var(--font-sans);
    }

    /* Main body: Left specs, Right QR */
    .sticker-main-body {
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        flex: 1;
        overflow: hidden;
        gap: 1.5mm;
    }

    .sticker-info-left {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow: hidden;
        text-align: left;
    }

    .sticker-badges-row {
        display: flex;
        gap: 1mm;
        flex-wrap: wrap;
        align-items: center;
        margin-bottom: 1.5mm;
    }

    .sticker-category-badge {
        font-size: 7.5pt;
        font-weight: 800;
        color: var(--primary);
        background: #eef2ff;
        padding: 0.5mm 1.5mm;
        border-radius: 2px;
        display: inline-block;
        border: 0.3pt solid #c7d2fe;
        text-transform: uppercase;
    }

    .sticker-brand-badge {
        font-size: 7.5pt;
        font-weight: 800;
        color: #047857;
        background: #ecfdf5;
        padding: 0.5mm 1.5mm;
        border-radius: 2px;
        display: inline-block;
        border: 0.3pt solid #a7f3d0;
        text-transform: uppercase;
    }

    .sticker-spec-row {
        font-size: 9.5pt;
        line-height: 1.35;
        color: #111827;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sticker-label {
        font-weight: 600;
        color: #4b5563;
        font-size: 8pt;
    }
    .sticker-val {
        font-weight: 800;
        color: #111827;
        font-size: 10.2pt;
    }

    .sticker-id-line {
        font-family: var(--font-mono);
        font-size: 7pt;
        font-weight: 700;
        color: #374151;
        margin-top: 1mm;
        word-break: break-all;
        line-height: 1.2;
    }

    /* Right: Large QR with 1.5mm quiet zone */
    .sticker-qr-right {
        width: 43mm;
        height: 43mm;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        border: 0.3pt solid #e5e7eb;
        border-radius: 3px;
        padding: 1.5mm;
    }

    .sticker-qr-box {
        width: 40mm;
        height: 40mm;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sticker-qr-box canvas {
        display: none !important;
    }
    .sticker-qr-box img {
        display: block !important;
        width: 40mm !important;
        height: 40mm !important;
        object-fit: contain;
    }

    .sticker-empty {
        border: 1px dashed var(--gray-100) !important;
        background: var(--gray-100) !important;
    }
    .sticker-empty .sticker-company-bar,
    .sticker-empty .sticker-main-body { display: none !important; }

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

        .sticker-company-bar {
            width: 100% !important;
            text-align: center !important;
            border-bottom: 0.5pt solid #111827 !important;
            padding-bottom: 1mm !important;
            margin-bottom: 1.5mm !important;
        }
        .sticker-company-name {
            font-size: 8pt !important;
            font-weight: 800 !important;
            letter-spacing: 0.04em !important;
            color: #111827 !important;
        }

        .sticker-main-body {
            display: flex !important;
            flex-direction: row !important;
            justify-content: space-between !important;
            align-items: center !important;
            width: 100% !important;
            flex: 1 !important;
            overflow: hidden !important;
            gap: 1.5mm !important;
        }

        .sticker-info-left {
            flex: 1 !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            overflow: hidden !important;
            text-align: left !important;
        }

        .sticker-badges-row {
            display: flex !important;
            gap: 1mm !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            margin-bottom: 1.5mm !important;
        }

        .sticker-category-badge {
            font-size: 7.5pt !important;
            font-weight: 800 !important;
            color: var(--primary) !important;
            background: #eef2ff !important;
            padding: 0.5mm 1.5mm !important;
            border-radius: 2px !important;
            display: inline-block !important;
            border: 0.3pt solid #c7d2fe !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            text-transform: uppercase !important;
        }

        .sticker-brand-badge {
            font-size: 7.5pt !important;
            font-weight: 800 !important;
            color: #047857 !important;
            background: #ecfdf5 !important;
            padding: 0.5mm 1.5mm !important;
            border-radius: 2px !important;
            display: inline-block !important;
            border: 0.3pt solid #a7f3d0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            text-transform: uppercase !important;
        }

        .sticker-spec-row {
            font-size: 9.5pt !important;
            line-height: 1.35 !important;
            color: #111827 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
        }
        .sticker-label {
            font-weight: 600 !important;
            color: #4b5563 !important;
            font-size: 8pt !important;
        }
        .sticker-val {
            font-weight: 800 !important;
            color: #111827 !important;
            font-size: 10.2pt !important;
        }

        .sticker-id-line {
            font-family: var(--font-mono) !important;
            font-size: 7pt !important;
            font-weight: 700 !important;
            color: #374151 !important;
            margin-top: 1mm !important;
            word-break: break-all !important;
            line-height: 1.2 !important;
        }

        .sticker-qr-right {
            width: 43mm !important;
            height: 43mm !important;
            flex-shrink: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: #fff !important;
            border: 0.3pt solid #e5e7eb !important;
            border-radius: 3px !important;
            padding: 1.5mm !important;
        }

        .sticker-qr-box {
            width: 40mm !important;
            height: 40mm !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .sticker-qr-box canvas {
            display: none !important;
        }
        .sticker-qr-box img {
            display: block !important;
            width: 40mm !important;
            height: 40mm !important;
            object-fit: contain !important;
        }

        .sticker-empty {
            border: 0.3pt dashed #e5e7eb !important;
            background: #fafafa !important;
        }
        .sticker-empty .sticker-company-bar,
        .sticker-empty .sticker-main-body { display: none !important; }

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
    <div id="sheets-container"></div>

    <?php endif; ?>

</div><!-- /.page-body -->


<!-- ═══════════════════════════════════════════════════════════════
     SCRIPTS
═══════════════════════════════════════════════════════════════════ -->
<script>
(function () {
    'use strict';

    var rawPackets = <?= json_encode($packets) ?>;
    var copiesSelect = document.getElementById('copies-select');

    function renderSheets(copies) {
        var container = document.getElementById('sheets-container');
        if (!container) return;
        container.innerHTML = '';

        if (!rawPackets || rawPackets.length === 0) return;

        // Expand packets by number of copies
        var expanded = [];
        rawPackets.forEach(function (pkt) {
            for (var c = 0; c < copies; c++) {
                expanded.push(pkt);
            }
        });

        var totalSheets = Math.ceil(expanded.length / 10) || 1;
        var sheetNum = 0;
        var onSheet = 0;
        var grid = null;

        expanded.forEach(function (pkt, idx) {
            if (idx % 10 === 0) {
                sheetNum++;
                var label = document.createElement('div');
                label.className = 'sheet-label no-print';
                label.textContent = 'Sheet ' + sheetNum + ' of ' + totalSheets;
                container.appendChild(label);

                var sheet = document.createElement('div');
                sheet.className = 'sticker-sheet';
                sheet.setAttribute('data-sheet', sheetNum);

                grid = document.createElement('div');
                grid.className = 'sticker-grid';
                sheet.appendChild(grid);
                container.appendChild(sheet);
                onSheet = 0;
            }
            onSheet++;

            var sticker = document.createElement('div');
            sticker.className = 'sticker';
            sticker.setAttribute('data-qr', pkt.qr_id);

            var catName = (pkt.category && pkt.category.trim() !== '') ? pkt.category : 'Tarpaulin';
            var brandBadge = (pkt.brand && pkt.brand.trim() !== '') ? '<div class="sticker-brand-badge">' + pkt.brand + '</div>' : '';
            var sizeStr = pkt.size || 'N/A';
            var sizeRowHtml = '';
            if (sizeStr !== 'N/A' && sizeStr !== '-') {
                var dispSize = sizeStr + (sizeStr.indexOf('ft') === -1 ? ' ft' : '');
                sizeRowHtml = '<div class="sticker-spec-row"><span class="sticker-label">Size:</span> <span class="sticker-val">' + dispSize + '</span></div>';
            }

            sticker.innerHTML = 
                '<div class="sticker-company-bar">' +
                    '<span class="sticker-company-name">ESSEN SPECIALITY FILMS PVT. LTD.</span>' +
                '</div>' +
                '<div class="sticker-main-body">' +
                    '<div class="sticker-info-left">' +
                        '<div class="sticker-badges-row">' +
                            '<div class="sticker-category-badge">' + catName + '</div>' +
                            brandBadge +
                        '</div>' +
                        '<div class="sticker-spec-row"><span class="sticker-label">GSM:</span> <span class="sticker-val">' + (parseInt(pkt.gsm, 10) || 0) + '</span></div>' +
                        sizeRowHtml +
                        '<div class="sticker-spec-row"><span class="sticker-label">Color:</span> <span class="sticker-val">' + (pkt.color || '') + '</span></div>' +
                        '<div class="sticker-id-line">' + pkt.qr_id + '</div>' +
                    '</div>' +
                    '<div class="sticker-qr-right">' +
                        '<div class="sticker-qr-box" id="qr-box-' + idx + '"></div>' +
                    '</div>' +
                '</div>';

            grid.appendChild(sticker);
        });

        // Pad last sheet with empty stickers to complete the 2x5 grid cleanly
        if (grid && onSheet < 10) {
            for (var e = 0; e < (10 - onSheet); e++) {
                var empty = document.createElement('div');
                empty.className = 'sticker sticker-empty';
                grid.appendChild(empty);
            }
        }

        // Initialize QRCode for every generated sticker directly
        expanded.forEach(function (pkt, idx) {
            var targetEl = document.getElementById('qr-box-' + idx);
            if (!targetEl || !pkt.qr_id) return;
            try {
                new QRCode(targetEl, {
                    text:         pkt.qr_id,
                    width:        140,
                    height:       140,
                    colorDark:    '#111827',
                    colorLight:   '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            } catch (err) {
                targetEl.textContent = pkt.qr_id;
            }
        });

        // Update bar-meta count if present
        var barMeta = document.querySelector('.bar-meta');
        if (barMeta) {
            barMeta.innerHTML = expanded.length + ' sticker' + (expanded.length !== 1 ? 's' : '') + ' &middot; ' + totalSheets + ' sheet' + (totalSheets !== 1 ? 's' : '');
        }
    }

    if (copiesSelect) {
        copiesSelect.addEventListener('change', function () {
            var copies = parseInt(this.value, 10) || 1;
            renderSheets(copies);
        });
    }

    window.executePrint = function () {
        var copies = parseInt(copiesSelect ? copiesSelect.value : 1, 10) || 1;
        renderSheets(copies);
        setTimeout(function () {
            window.print();
        }, 150);
    };

    // Initial render with selected copies
    renderSheets(copiesSelect ? (parseInt(copiesSelect.value, 10) || 1) : 1);

    /* ─── Keyboard: close overlay on Escape ─────────────────── */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var ov = document.getElementById('confirm-overlay');
            if (ov) ov.classList.remove('active');
        }
    });

    /* ─── Close overlay on backdrop click ───────────────────── */
    var ovEl = document.getElementById('confirm-overlay');
    if (ovEl) {
        ovEl.addEventListener('click', function (e) {
            if (e.target === this) this.classList.remove('active');
        });
    }

    /* ─── Auto-dismiss success flash ────────────────────────── */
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
