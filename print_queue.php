<?php
/**
 * print_queue.php
 * Fetches all 'warehouse' packets and renders them as A4-formatted
 * sticker sheets ready for physical printing.
 *
 * Layout: 2 columns × 5 rows = 10 stickers per A4 sheet.
 * Each sticker: Company header → Material specs → QR code → QR ID.
 */
require_once 'config/db.php';

// ── Fetch all warehouse packets ──────────────────────────────────
try {
    $stmt    = $pdo->query(
        "SELECT id, qr_id, gsm, size, color, created_at
         FROM   packets
         WHERE  status = 'warehouse'
         ORDER  BY created_at DESC"
    );
    $packets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $packets = [];
    $db_error = htmlspecialchars($e->getMessage());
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

    <!-- qrcode.js — only external dependency on this page -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
    /* ══════════════════════════════════════════════════════════════
       SCREEN STYLES — shown to user before printing
    ══════════════════════════════════════════════════════════════ */

    /* ── Reset & Base ─────────────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        --primary:       #4f46e5;
        --primary-dark:  #3730a3;
        --primary-faint: #eef2ff;
        --gray-50:  #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-400: #9ca3af;
        --gray-500: #6b7280;
        --gray-900: #111827;
        --success:  #16a34a;
        --font-sans: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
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

    /* ── Top Action Bar ───────────────────────────────────────── */
    .action-bar {
        position: sticky;
        top: 0;
        z-index: 100;
        background: var(--primary);
        box-shadow: 0 2px 10px rgba(79,70,229,0.35);
        padding: 0.7rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .action-bar-brand {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }

    .brand-circle {
        width: 30px; height: 30px;
        background: rgba(255,255,255,0.9);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.72rem; font-weight: 900;
        color: var(--primary);
        flex-shrink: 0;
    }

    .brand-name {
        font-size: 0.85rem;
        font-weight: 700;
        color: #fff;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .action-bar-right {
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .bar-meta {
        font-size: 0.78rem;
        color: rgba(255,255,255,0.7);
        font-weight: 500;
        padding-right: 0.4rem;
        border-right: 1px solid rgba(255,255,255,0.2);
        margin-right: 0.2rem;
    }

    .btn-bar {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.82rem;
        font-weight: 600;
        border-radius: 8px;
        padding: 0.4rem 0.9rem;
        cursor: pointer;
        transition: all 0.15s ease;
        border: none;
        white-space: nowrap;
    }

    .btn-print-bar {
        background: #fff;
        color: var(--primary);
        box-shadow: 0 2px 8px rgba(0,0,0,0.12);
    }
    .btn-print-bar:hover {
        background: var(--primary-faint);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.16);
    }

    .btn-back-bar {
        background: rgba(255,255,255,0.12);
        color: #fff;
        border: 1.5px solid rgba(255,255,255,0.3);
    }
    .btn-back-bar:hover {
        background: rgba(255,255,255,0.22);
        border-color: rgba(255,255,255,0.55);
        transform: translateY(-1px);
    }

    /* ── Screen: Sheet Preview Wrapper ───────────────────────── */
    .page-body {
        padding: 2rem 1.5rem 3rem;
    }

    .page-title-row {
        margin-bottom: 1.5rem;
    }
    .page-title-row h1 {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--primary-dark);
    }
    .page-title-row p {
        font-size: 0.82rem;
        color: var(--gray-500);
        margin-top: 0.2rem;
    }

    /* Sheet separator label on screen */
    .sheet-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--gray-400);
        margin-bottom: 0.6rem;
        margin-top: 1.75rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .sheet-label::before, .sheet-label::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--gray-200);
    }

    /* ── Sticker Sheet (screen preview) ──────────────────────── */
    .sticker-sheet {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.1), 0 0 0 1px rgba(0,0,0,0.05);
        padding: 8mm;
        width: fit-content;
        max-width: 100%;
        margin: 0 auto;
    }

    .sticker-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 3mm;
    }

    /* ── Single Sticker ───────────────────────────────────────── */
    .sticker {
        width:  95mm;
        height: 55mm;
        border: 1px dashed var(--gray-200);
        border-radius: 4px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        padding: 3mm 3mm 2.5mm;
        overflow: hidden;
        background: #fff;
        position: relative;
    }

    /* Subtle indigo top stripe */
    .sticker::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 2.5mm;
        background: linear-gradient(90deg, var(--primary), #818cf8);
        border-radius: 3px 3px 0 0;
    }

    /* Company name row */
    .sticker-company {
        font-size: 5.5pt;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--primary);
        text-align: center;
        margin-top: 1.5mm; /* clear the top stripe */
        white-space: nowrap;
    }

    /* Material specs */
    .sticker-specs {
        text-align: center;
        line-height: 1.35;
    }

    .sticker-gsm-size {
        font-size: 10pt;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: 0.02em;
    }

    .sticker-color-line {
        font-size: 7.5pt;
        font-weight: 600;
        color: var(--gray-500);
        margin-top: 0.5mm;
    }

    /* QR code container */
    .sticker-qr {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* QR ID */
    .sticker-id {
        font-family: var(--font-mono);
        font-size: 5pt;
        color: var(--gray-400);
        text-align: center;
        letter-spacing: 0.04em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        width: 100%;
    }

    /* ── Empty State ──────────────────────────────────────────── */
    .empty-state {
        text-align: center;
        padding: 4rem 1rem;
        background: #fff;
        border-radius: 12px;
        max-width: 480px;
        margin: 0 auto;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    }
    .empty-state .empty-icon {
        font-size: 3rem;
        opacity: 0.4;
        display: block;
        margin-bottom: 1rem;
    }
    .empty-state h2 {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--gray-900);
        margin-bottom: 0.4rem;
    }
    .empty-state p {
        font-size: 0.85rem;
        color: var(--gray-400);
    }
    .empty-state .btn-go {
        display: inline-block;
        margin-top: 1.25rem;
        background: var(--primary);
        color: #fff;
        font-weight: 600;
        font-size: 0.875rem;
        padding: 0.55rem 1.25rem;
        border-radius: 8px;
        transition: opacity 0.15s;
    }
    .empty-state .btn-go:hover { opacity: 0.88; }

    /* ── DB Error ─────────────────────────────────────────────── */
    .db-error {
        background: #fee2e2;
        border: 1px solid #fca5a5;
        color: #7f1d1d;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        margin-bottom: 1.5rem;
    }


    /* ══════════════════════════════════════════════════════════════
       PRINT STYLES — what actually goes to the printer
    ══════════════════════════════════════════════════════════════ */
    @media print {
        /* Hide all screen-only UI */
        .action-bar,
        .page-title-row,
        .sheet-label,
        .no-print {
            display: none !important;
        }

        /* Reset body for print */
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

        html, body {
            margin: 0;
            padding: 0;
            background: #fff !important;
            width: 210mm;
        }

        .page-body {
            padding: 0;
            background: #fff !important;
        }

        /* Each sheet = one A4 page */
        .sticker-sheet {
            width: 210mm;
            height: 297mm;
            padding: 5mm;
            margin: 0;
            background: #fff !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            page-break-after: always;
            break-after: page;
            overflow: hidden;
        }

        /* Last sheet: no trailing page break */
        .sticker-sheet:last-child {
            page-break-after: avoid;
            break-after: avoid;
        }

        /* Precise 2×5 grid */
        .sticker-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3mm;
            width: 200mm;
            height: 287mm;
        }

        /* Each sticker cell: exact A4 proportions */
        .sticker {
            width:  98.5mm;
            height: 55.4mm;
            border: 0.4pt solid #ccc !important;
            border-radius: 2px !important;
            padding: 2.5mm 3mm 2mm;
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
            background: #fff !important;
        }

        /* Keep the accent stripe in print */
        .sticker::before {
            background: linear-gradient(90deg, #4f46e5, #818cf8) !important;
            height: 2mm;
        }

        /* Empty sticker cells (when sheet isn't full) */
        .sticker-empty {
            border: 0.4pt dashed #e5e7eb !important;
            background: #fff !important;
        }
        .sticker-empty::before { display: none; }
    }
    </style>
</head>
<body>

<!-- ══════════════════════════════════════════════════════════════
     ACTION BAR (screen only — hidden at print)
══════════════════════════════════════════════════════════════════ -->
<div class="action-bar no-print">
    <div class="action-bar-brand">
        <div class="brand-circle">E</div>
        <span class="brand-name">ESSEN Speciality Films</span>
    </div>
    <div class="action-bar-right">
        <?php if ($total > 0): ?>
        <span class="bar-meta">
            <?= $total ?> sticker<?= $total === 1 ? '' : 's' ?> &nbsp;/&nbsp; <?= $total_sheets ?> sheet<?= $total_sheets === 1 ? '' : 's' ?>
        </span>
        <?php endif; ?>
        <a href="index.php" class="btn-bar btn-back-bar">&#x2190; Dashboard</a>
        <?php if ($total > 0): ?>
        <button class="btn-bar btn-print-bar" onclick="window.print()" id="btn-print-sheets">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print Sheets
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════
     PAGE BODY
══════════════════════════════════════════════════════════════════ -->
<div class="page-body">

    <!-- Page Title (screen only) -->
    <div class="page-title-row no-print">
        <h1>A4 Print Queue</h1>
        <p>Preview your sticker sheets below. Click <strong>Print Sheets</strong> to send to your sticker printer.</p>
    </div>

    <?php if (isset($db_error)): ?>
    <div class="db-error no-print">&#x274C; Database error: <?= $db_error ?></div>
    <?php endif; ?>

    <?php if ($total === 0): ?>
    <!-- ── Empty State ─────────────────────────────────────────── -->
    <div class="empty-state no-print">
        <span class="empty-icon">&#x1F4CB;</span>
        <h2>No stickers in the queue</h2>
        <p>Go to QR Generate and add some packets to the warehouse queue first.</p>
        <a href="generate.php" class="btn-go">Go to QR Generate</a>
    </div>

    <?php else: ?>
    <!-- ══════════════════════════════════════════════════════════
         STICKER SHEETS LOOP
    ════════════════════════════════════════════════════════════ -->
    <?php
    $sheet_num   = 0;
    $in_grid     = false;
    $packets_on_current_sheet = 0;

    foreach ($packets as $i => $pkt):
        // ── Start a new sheet every 10 stickers ──────────────────
        if ($i % 10 === 0):
            // Close previous grid/sheet
            if ($in_grid): ?>
                    </div><!-- /.sticker-grid -->
                </div><!-- /.sticker-sheet -->
            <?php endif;

            $sheet_num++;
            $in_grid = true;
            $packets_on_current_sheet = 0;
        ?>

        <!-- Sheet separator label (screen only) -->
        <div class="sheet-label no-print">Sheet <?= $sheet_num ?></div>

        <div class="sticker-sheet">
            <div class="sticker-grid">
        <?php endif; // end "start new sheet" ?>

        <?php $packets_on_current_sheet++; ?>

        <!-- ── Single Sticker ───────────────────────────────────── -->
        <div class="sticker"
             data-qr="<?= htmlspecialchars($pkt['qr_id']) ?>"
             id="sticker-<?= $i ?>">

            <!-- Company header -->
            <div class="sticker-company">ESSEN Speciality Films</div>

            <!-- Material description -->
            <div class="sticker-specs">
                <div class="sticker-gsm-size">
                    <?= (int)$pkt['gsm'] ?> GSM &nbsp;|&nbsp; <?= htmlspecialchars($pkt['size']) ?> ft
                </div>
                <div class="sticker-color-line"><?= htmlspecialchars($pkt['color']) ?></div>
            </div>

            <!-- QR code (rendered by JS) -->
            <div class="sticker-qr" id="qr-<?= $i ?>"></div>

            <!-- QR ID -->
            <div class="sticker-id"><?= htmlspecialchars($pkt['qr_id']) ?></div>

        </div><!-- /.sticker -->

    <?php endforeach; ?>

    <?php
    // ── Close the last grid + sheet ──────────────────────────────
    // Fill remaining empty cells so the grid always has 10 cells
    if ($in_grid && $packets_on_current_sheet < 10):
        $empties = 10 - $packets_on_current_sheet;
        for ($e = 0; $e < $empties; $e++):
    ?>
        <div class="sticker sticker-empty"></div>
    <?php
        endfor;
    endif;
    ?>
            </div><!-- /.sticker-grid -->
        </div><!-- /.sticker-sheet -->

    <?php endif; // end total > 0 ?>

</div><!-- /.page-body -->


<!-- ══════════════════════════════════════════════════════════════
     QR CODE RENDERER
     Iterates every .sticker[data-qr] and renders via qrcode.js
══════════════════════════════════════════════════════════════════ -->
<script>
(function () {
    'use strict';

    // Wait for qrcode.js to be ready (it's synchronously loaded above)
    var stickers = document.querySelectorAll('.sticker[data-qr]');

    stickers.forEach(function (sticker, idx) {
        var qrValue  = sticker.getAttribute('data-qr');
        var targetEl = document.getElementById('qr-' + idx);
        if (!targetEl || !qrValue) return;

        // Render the QR code
        // 80px ≈ 21mm — small enough for the sticker, big enough to scan
        new QRCode(targetEl, {
            text:            qrValue,
            width:           80,
            height:          80,
            colorDark:       '#111827',
            colorLight:      '#ffffff',
            correctLevel:    QRCode.CorrectLevel.M   // medium error correction
        });
    });
})();
</script>

</body>
</html>
