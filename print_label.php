<?php
require_once 'config/db.php';

$qr_id    = isset($_GET['qr_id'])    ? trim($_GET['qr_id'])    : '';
$gsm      = isset($_GET['gsm'])      ? (int)$_GET['gsm']       : 0;
$size     = isset($_GET['size'])     ? trim($_GET['size'])     : '';
$color    = isset($_GET['color'])    ? trim($_GET['color'])    : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$brand    = isset($_GET['brand'])    ? trim($_GET['brand'])    : '';

// If category or other details missing, try fetching from database
if ($qr_id !== '' && ($category === '' || $gsm === 0 || $brand === '')) {
    try {
        $stmt = $pdo->prepare("SELECT qr_id, gsm, size, color, brand, category FROM packets WHERE qr_id = :qr_id LIMIT 1");
        $stmt->execute([':qr_id' => $qr_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $gsm      = $gsm ?: (int)$row['gsm'];
            $size     = $size ?: $row['size'];
            $color    = $color ?: $row['color'];
            $category = $category ?: $row['category'];
            $brand    = $brand ?: (string)$row['brand'];
        }
    } catch (PDOException $e) {
        // Ignore DB error and use GET fallbacks
    }
}

if ($category === '') $category = 'Tarpaulin';
if ($size === '')     $size = 'N/A';

include 'includes/header.php';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="container text-center my-5">
    <div class="d-inline-block text-start mb-4">
        <!-- Standalone Label matching reference layout (98.75mm x 55.4mm) -->
        <div id="print-area" class="sticker-label-card">
            <div class="sticker-company-bar">
                <span class="sticker-company-name">ESSEN SPECIALITY FILMS PVT. LTD.</span>
            </div>
            <div class="sticker-main-body">
                <div class="sticker-info-left">
                    <div class="sticker-badges-row">
                        <div class="sticker-category-badge"><?= htmlspecialchars($category) ?></div>
                        <?php if ($brand !== '' && $brand !== 'null'): ?>
                        <div class="sticker-brand-badge"><?= htmlspecialchars($brand) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="sticker-spec-row"><span class="sticker-label">GSM:</span> <span class="sticker-val"><?= $gsm ?></span></div>
                    <?php if ($size !== 'N/A' && $size !== '-'): ?>
                    <div class="sticker-spec-row">
                        <span class="sticker-label">Size:</span> 
                        <span class="sticker-val"><?= htmlspecialchars($size) ?> <?= strpos($size, 'ft') === false ? 'ft' : '' ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="sticker-spec-row"><span class="sticker-label">Color:</span> <span class="sticker-val"><?= htmlspecialchars($color) ?></span></div>
                    <div class="sticker-id-line"><?= htmlspecialchars($qr_id) ?></div>
                </div>
                <div class="sticker-qr-right">
                    <div class="sticker-qr-box" id="qrcode"></div>
                </div>
            </div>
        </div>
    </div>

    <div>
        <button onclick="window.print()" class="btn btn-success btn-lg px-5 me-2">&#x1F5A8; Print Label</button>
        <a href="generate.php" class="btn btn-secondary btn-lg">&#x2190; Back to Production</a>
        <a href="print_queue.php" class="btn btn-outline-dark btn-lg ms-2">View A4 Print Queue</a>
    </div>
</div>

<script>
(function() {
    var target = document.getElementById("qrcode");
    if (target && "<?= htmlspecialchars($qr_id) ?>") {
        try {
            new QRCode(target, {
                text: "<?= htmlspecialchars($qr_id) ?>",
                width: 140,
                height: 140,
                colorDark: "#111827",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
        } catch(e) {
            target.textContent = "<?= htmlspecialchars($qr_id) ?>";
        }
    }
})();
</script>

<style>
    .sticker-label-card {
        width: 98.75mm;
        height: 55.4mm;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        background: #fff;
        padding: 2.5mm 3mm 2.5mm;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        margin: 0 auto;
    }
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

    @media print {
        body * { visibility: hidden; background: #fff !important; }
        #print-area, #print-area * { visibility: visible; }
        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            border: 0.3pt solid #d1d5db !important;
            box-shadow: none !important;
            margin: 0 !important;
        }
        .sticker-category-badge, .sticker-brand-badge {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .sticker-qr-box canvas { display: none !important; }
        .sticker-qr-box img { display: block !important; width: 40mm !important; height: 40mm !important; }
        .navbar, .btn, footer, .header { display: none !important; }
    }
</style>
<?php include 'includes/footer.php'; ?>