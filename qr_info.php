<?php
// qr_info.php — QR Information page: Lookup packet details by QR ID
require_once 'config/db.php';

$qr_id = isset($_GET['qr_id']) ? trim($_GET['qr_id']) : '';
$packet = null;
$error_msg = null;

if ($qr_id !== '') {
    try {
        // Reuse existing packet lookup logic (similar to verify_scan.php / history.php)
        $stmt = $pdo->prepare(
            "SELECT p.*, o.customer_name, o.id as order_num, o.status as order_status 
             FROM packets p 
             LEFT JOIN dispatch_orders o ON p.dispatch_order_id = o.id 
             WHERE p.qr_id = ?"
        );
        $stmt->execute([$qr_id]);
        $packet = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$packet) {
            $error_msg = "No packet found matching QR ID: " . htmlspecialchars($qr_id);
        }
    } catch (PDOException $e) {
        $error_msg = "Database error during lookup: " . htmlspecialchars($e->getMessage());
    }
}

$page_title = 'QR Information';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';
?>

<div class="container py-4" style="max-width: 800px;">

  <!-- Page Header -->
  <div class="page-header text-center mb-4">
    <h1>QR Information Lookup</h1>
    <p>Scan a tarpaulin QR label or enter its Packet Number to inspect full manufacturing and dispatch details.</p>
  </div>

  <!-- Search & Camera Scanner Section -->
  <div class="queue-card mb-4">
    <div class="p-4">
      <form method="GET" action="qr_info.php" class="row g-2 align-items-center justify-content-center">
        <div class="col-sm-8">
          <input type="text" name="qr_id" id="lookup_qr_input" class="input-custom w-100 m-0" 
                 placeholder="Enter Packet QR ID (e.g. PKT-178...)" 
                 value="<?= htmlspecialchars($qr_id) ?>" required autofocus>
        </div>
        <div class="col-sm-4 d-flex gap-2">
          <button type="submit" class="btn-primary-custom m-0 flex-grow-1">Inspect</button>
          <button type="button" id="btn-toggle-camera" class="btn-ghost m-0 px-3" title="Scan with Camera" style="border: 1px solid var(--gray-300); border-radius: var(--radius-sm);">
            &#x1F4F7; Scan
          </button>
        </div>
      </form>

      <!-- Camera Scanner Container -->
      <div id="camera-section" class="mt-3" style="display: none;">
        <div id="reader" style="width: 100%; max-width: 450px; margin: 0 auto; border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--card-shadow);"></div>
        <div class="text-center mt-2">
          <button type="button" id="btn-close-camera" class="btn-ghost text-danger font-monospace" style="font-size:0.85rem;">Cancel Camera</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Error Alert -->
  <?php if ($error_msg): ?>
  <div class="flash-error mb-4" role="alert">
    <span>&#x274C; <?= $error_msg ?></span>
  </div>
  <?php endif; ?>

  <!-- Packet Details Display -->
  <?php if ($packet): ?>
  <div class="queue-card overflow-hidden">
    <div class="queue-card-header bg-primary text-white d-flex justify-content-between align-items-center p-3" style="background: var(--primary) !important; color: #fff !important;">
      <div>
        <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.08em; opacity:0.85;">Packet Details</span>
        <h2 class="m-0 font-monospace" style="font-size: 1.4rem; font-weight: 700; color: #fff;"><?= htmlspecialchars($packet['qr_id']) ?></h2>
      </div>
      <div>
        <?php if ($packet['status'] === 'dispatched'): ?>
          <span class="badge bg-success px-3 py-2" style="font-size:0.85rem;">Dispatched</span>
        <?php elseif ($packet['status'] === 'warehouse'): ?>
          <span class="badge bg-warning text-dark px-3 py-2" style="font-size:0.85rem;">In Warehouse</span>
        <?php elseif ($packet['status'] === 'printed'): ?>
          <span class="badge bg-info text-dark px-3 py-2" style="font-size:0.85rem;">Printed</span>
        <?php else: ?>
          <span class="badge bg-primary px-3 py-2" style="font-size:0.85rem;">Production</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="p-4">
      <div class="row g-4">
        
        <!-- Specification Column -->
        <div class="col-md-6">
          <h3 style="font-size:0.95rem; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid var(--gray-200); padding-bottom:0.5rem;">Material Specifications</h3>
          <dl class="row mb-0 mt-3" style="row-gap: 0.75rem;">
            <dt class="col-5 text-muted">Packet Number:</dt>
            <dd class="col-7 font-monospace fw-bold m-0"><?= htmlspecialchars($packet['qr_id']) ?></dd>

            <dt class="col-5 text-muted">GSM:</dt>
            <dd class="col-7 fw-bold m-0"><span class="spec-pill"><?= (int)$packet['gsm'] ?> GSM</span></dd>

            <dt class="col-5 text-muted">Size:</dt>
            <dd class="col-7 fw-bold m-0"><span class="spec-pill"><?= htmlspecialchars($packet['size']) ?> <?= ($packet['size'] !== 'N/A' && $packet['size'] !== '-' && strpos($packet['size'], 'ft') === false) ? 'ft' : '' ?></span></dd>

            <dt class="col-5 text-muted">Color:</dt>
            <dd class="col-7 fw-bold m-0"><span class="spec-pill"><?= ucfirst(htmlspecialchars($packet['color'])) ?></span></dd>

            <dt class="col-5 text-muted">Brand:</dt>
            <dd class="col-7 fw-bold m-0">
              <?= !empty($packet['brand']) ? '<span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;">' . htmlspecialchars($packet['brand']) . '</span>' : '<span class="text-muted fst-italic">Not Specified</span>' ?>
            </dd>

            <dt class="col-5 text-muted">Category:</dt>
            <dd class="col-7 fw-bold m-0">
              <?= !empty($packet['category']) ? '<span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;">' . htmlspecialchars($packet['category']) . '</span>' : '<span class="text-muted fst-italic">Not Specified</span>' ?>
            </dd>

            <dt class="col-5 text-muted">Weight:</dt>
            <dd class="col-7 m-0">
              <?= !empty($packet['weight']) && (float)$packet['weight'] > 0 ? number_format((float)$packet['weight'], 2) . ' kg' : '<span class="text-muted fst-italic">Not Specified</span>' ?>
            </dd>
          </dl>
        </div>

        <!-- Lifecycle & Dispatch Column -->
        <div class="col-md-6">
          <h3 style="font-size:0.95rem; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:0.05em; border-bottom:1px solid var(--gray-200); padding-bottom:0.5rem;">Status &amp; Lifecycle</h3>
          <dl class="row mb-0 mt-3" style="row-gap: 0.75rem;">
            <dt class="col-5 text-muted">Current Status:</dt>
            <dd class="col-7 m-0">
              <?php if ($packet['status'] === 'dispatched'): ?>
                <span class="badge bg-success">Dispatched</span>
              <?php elseif ($packet['status'] === 'printed'): ?>
                <span class="badge bg-info text-dark">Printed</span>
              <?php else: ?>
                <span class="badge bg-warning text-dark">In Warehouse</span>
              <?php endif; ?>
            </dd>

            <dt class="col-5 text-muted">Created Date:</dt>
            <dd class="col-7 m-0"><?= date('d M Y, h:i A', strtotime($packet['created_at'])) ?></dd>

            <?php if (!empty($packet['printed_at'])): ?>
            <dt class="col-5 text-muted">Printed Date:</dt>
            <dd class="col-7 m-0"><?= date('d M Y, h:i A', strtotime($packet['printed_at'])) ?></dd>
            <?php endif; ?>

            <?php if (!empty($packet['warehouse_received_at'])): ?>
            <dt class="col-5 text-muted">Received In WH:</dt>
            <dd class="col-7 m-0">
              <?= date('d M Y, h:i A', strtotime($packet['warehouse_received_at'])) ?>
              <?php if (!empty($packet['warehouse_operator'])): ?>
              <div style="font-size:0.8rem; color:var(--gray-600);">Receiver: <strong><?= htmlspecialchars($packet['warehouse_operator']) ?></strong></div>
              <?php endif; ?>
            </dd>
            <?php endif; ?>

            <dt class="col-5 text-muted">Dispatch Status:</dt>
            <dd class="col-7 m-0">
              <?php if ($packet['status'] === 'dispatched'): ?>
                <div class="text-success fw-bold">&#x2705; Dispatched</div>
                <?php if (!empty($packet['customer_name'])): ?>
                  <div style="font-size:0.85rem;" class="mt-1">
                    Customer: <strong><?= htmlspecialchars($packet['customer_name']) ?></strong> (Order #<?= (int)$packet['order_num'] ?>)
                  </div>
                <?php endif; ?>
                <?php if (!empty($packet['dispatched_at'])): ?>
                  <div style="font-size:0.8rem; color:var(--gray-500);">
                    Dispatched on <?= date('d M Y, h:i A', strtotime($packet['dispatched_at'])) ?>
                  </div>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted fst-italic">Not Dispatched Yet</span>
              <?php endif; ?>
            </dd>
          </dl>
        </div>

      </div>
    </div>
  </div>
  <?php endif; ?>

</div>

<!-- html5-qrcode library for camera scanning -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript" defer></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnToggleCamera = document.getElementById('btn-toggle-camera');
    const btnCloseCamera = document.getElementById('btn-close-camera');
    const cameraSection = document.getElementById('camera-section');
    const lookupInput = document.getElementById('lookup_qr_input');
    let html5QrcodeScanner = null;

    if (btnToggleCamera && cameraSection) {
        btnToggleCamera.addEventListener('click', function() {
            cameraSection.style.display = 'block';
            btnToggleCamera.disabled = true;

            html5QrcodeScanner = new Html5QrcodeScanner("reader", {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                rememberLastUsedCamera: true
            }, false);

            html5QrcodeScanner.render(function(decodedText) {
                // On scan success, populate input and submit lookup
                lookupInput.value = decodedText.trim();
                if (html5QrcodeScanner) {
                    html5QrcodeScanner.clear().catch(() => {});
                }
                window.location.href = 'qr_info.php?qr_id=' + encodeURIComponent(decodedText.trim());
            }, function(error) {
                // Ignore frame scan errors
            });
        });

        btnCloseCamera.addEventListener('click', function() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear().catch(() => {});
            }
            cameraSection.style.display = 'none';
            btnToggleCamera.disabled = false;
        });
    }
});
</script>
</body>
</html>
