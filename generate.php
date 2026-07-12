<?php
// generate.php — Production: Add packets to the QR print queue
require_once 'config/db.php';

define('A4_SHEET_CAPACITY', 10);

$success_message = '';
$error_message   = '';
$added_qr_ids    = [];

// ── FORM SUBMISSION ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = isset($_POST['category'])      ? trim($_POST['category'])            : 'Tarpaulin';
    $brand    = isset($_POST['brand']) && in_array(trim($_POST['brand']), ['Esslene', 'Essguard'], true) ? trim($_POST['brand']) : 'Esslene';
    $gsm      = isset($_POST['gsm'])           ? (int)   trim($_POST['gsm'])         : 0;
    $width    = isset($_POST['size_width'])    ? (float) trim($_POST['size_width'])  : 0;
    $height   = isset($_POST['size_height'])   ? (float) trim($_POST['size_height']) : 0;
    $color    = isset($_POST['color'])         ? trim($_POST['color'])               : '';
    $qty      = isset($_POST['quantity'])      ? (int)   trim($_POST['quantity'])    : 0;

    if ($category === 'Tarpaulin') {
        $size = ($width > 0 && $height > 0) ? $width . 'x' . $height : '';
    } elseif ($category === 'Tarpaulin Roll') {
        $size = ($width > 0) ? (string) $width : '';
    } else {
        // Punch or Bike Cover
        $size = 'N/A';
    }

    // Count current queue
    try {
        $current_count = (int) $pdo->query(
            "SELECT COUNT(*) FROM packets WHERE status = 'production' AND printed_at IS NULL"
        )->fetchColumn();
    } catch (PDOException $e) {
        $current_count = 0;
    }
    $slots_free = A4_SHEET_CAPACITY - $current_count;

    if (!in_array($category, ['Tarpaulin', 'Tarpaulin Roll', 'Punch', 'Bike Cover'], true)) {
        $error_message = "Invalid product category selected.";
    } elseif ($gsm <= 0) {
        $error_message = "GSM must be a positive number.";
    } elseif ($category === 'Tarpaulin' && ($width <= 0 || $height <= 0)) {
        $error_message = "Please enter a valid Width and Height (in feet) for Tarpaulin.";
    } elseif ($category === 'Tarpaulin Roll' && $width <= 0) {
        $error_message = "Please enter a valid Roll Width (in feet) for Tarpaulin Roll.";
    } elseif ($color === '') {
        $error_message = "Color cannot be empty.";
    } elseif ($qty <= 0) {
        $error_message = "Quantity must be at least 1.";
    } elseif ($slots_free <= 0) {
        $error_message = "The print queue is full (" . A4_SHEET_CAPACITY . "/" . A4_SHEET_CAPACITY . "). Print the current A4 sheet before adding more.";
    } elseif ($qty > $slots_free) {
        $error_message = "Only <strong>{$slots_free}</strong> slot(s) remaining. Reduce the quantity or print first.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO packets (qr_id, gsm, size, color, category, brand, status, warehouse_received_at)
                 VALUES (:qr_id, :gsm, :size, :color, :category, :brand, 'production', NULL)"
            );
            $ts = time();
            for ($i = 0; $i < $qty; $i++) {
                $qr_id = 'PKT-' . $ts . '-' . ($i + 1) . '-' . rand(100, 999);
                $stmt->execute([
                    ':qr_id'    => $qr_id,
                    ':gsm'      => $gsm,
                    ':size'     => $size,
                    ':color'    => $color,
                    ':category' => $category,
                    ':brand'    => $brand,
                ]);
                $added_qr_ids[] = $qr_id;
            }
            $lbl = $qty === 1 ? 'sticker' : 'stickers';
            $size_disp = ($size !== 'N/A') ? " &middot; {$size}&nbsp;ft" : "";
            $success_message = "&#x2705; <strong>{$qty} {$lbl}</strong> ({$category} &middot; {$brand} &middot; {$gsm}&nbsp;GSM{$size_disp} &middot; " . htmlspecialchars($color) . ") added to queue.";
        } catch (PDOException $e) {
            $error_message = "Database error: " . htmlspecialchars($e->getMessage());
            $added_qr_ids  = [];
        }
    }
}

// ── FETCH QUEUE ───────────────────────────────────────────────────
try {
    $queue_packets = $pdo->query(
        "SELECT id, qr_id, gsm, size, color, category, brand, created_at
         FROM   packets
         WHERE  status = 'production' AND printed_at IS NULL
         ORDER  BY created_at DESC
         LIMIT  " . A4_SHEET_CAPACITY
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $queue_packets = [];
    $error_message = $error_message ?: "Could not load queue: " . htmlspecialchars($e->getMessage());
}

$queue_count = count($queue_packets);
$slots_free  = A4_SHEET_CAPACITY - $queue_count;

// Sticky field values on error
$pv_category = (isset($_POST['category'])    && $error_message) ? htmlspecialchars($_POST['category'])      : 'Tarpaulin';
$pv_brand    = (isset($_POST['brand'])       && $error_message) ? htmlspecialchars($_POST['brand'])         : 'Esslene';
$pv_gsm      = (isset($_POST['gsm'])         && $error_message) ? (int)  $_POST['gsm']                      : '';
$pv_width    = (isset($_POST['size_width'])  && $error_message) ? htmlspecialchars($_POST['size_width'])    : '';
$pv_height   = (isset($_POST['size_height']) && $error_message) ? htmlspecialchars($_POST['size_height'])   : '';
$pv_color    = (isset($_POST['color'])       && $error_message) ? htmlspecialchars($_POST['color'])         : '';
$pv_qty      = (isset($_POST['quantity'])    && $error_message) ? (int)  $_POST['quantity']                 : 1;

// Page config for header
$page_title = 'QR Generate';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';
?>

<div class="container py-4">

  <!-- Page Header -->
  <div class="page-header">
    <h1>QR Generate</h1>
    <p>Create packet QR labels and add them to the A4 print queue. Each sheet holds up to <strong><?= A4_SHEET_CAPACITY ?> stickers</strong>.</p>
  </div>

  <!-- Flash Messages -->
  <?php if ($success_message): ?>
  <div class="flash-success mb-4" data-auto-dismiss role="alert">
    <span><?= $success_message ?></span>
  </div>
  <?php elseif ($error_message): ?>
  <div class="flash-error mb-4" role="alert">
    <span>&#x274C; <?= $error_message ?></span>
  </div>
  <?php endif; ?>

  <div class="row g-4 align-items-start">

    <!-- ═══ LEFT: Form ═══════════════════════════════════════════ -->
    <div class="col-md-5">
      <div class="form-card">
        <div class="form-card-header">
          <h5>New Packet Details</h5>
          <p>One QR sticker will be generated per physical packet.</p>
        </div>
        <div class="p-4">
          <form method="POST" action="generate.php" id="generate-form" novalidate>

            <!-- Category -->
            <div class="mb-3">
              <label for="category" class="form-label-custom">Product Category</label>
              <select id="category" name="category" class="input-custom" required>
                <option value="Tarpaulin" <?= $pv_category === 'Tarpaulin' ? 'selected' : '' ?>>Tarpaulin</option>
                <option value="Tarpaulin Roll" <?= $pv_category === 'Tarpaulin Roll' ? 'selected' : '' ?>>Tarpaulin Roll</option>
                <option value="Punch" <?= $pv_category === 'Punch' ? 'selected' : '' ?>>Punch</option>
                <option value="Bike Cover" <?= $pv_category === 'Bike Cover' ? 'selected' : '' ?>>Bike Cover</option>
              </select>
            </div>

            <!-- Brand -->
            <div class="mb-3">
              <label for="brand" class="form-label-custom">Brand</label>
              <select id="brand" name="brand" class="input-custom" required>
                <option value="Esslene" <?= $pv_brand === 'Esslene' ? 'selected' : '' ?>>Esslene</option>
                <option value="Essguard" <?= $pv_brand === 'Essguard' ? 'selected' : '' ?>>Essguard</option>
              </select>
            </div>

            <!-- GSM -->
            <div class="mb-3">
              <label for="gsm" class="form-label-custom">GSM</label>
              <input type="number" id="gsm" name="gsm" class="input-custom"
                     placeholder="e.g. 120" min="1"
                     value="<?= $pv_gsm ?>" required>
            </div>

            <!-- Size: dynamically toggled based on category -->
            <div class="mb-3" id="size-group">
              <label class="form-label-custom" id="size-label">Size (ft)</label>
              <div class="size-row" id="size-row-container">
                <input type="number" id="size_width" name="size_width"
                       class="input-custom" placeholder="Width"
                       min="0.1" step="0.1"
                       value="<?= $pv_width ?>">
                <span class="size-sep" id="size-sep">&#xD7;</span>
                <input type="number" id="size_height" name="size_height"
                       class="input-custom" placeholder="Height"
                       min="0.1" step="0.1"
                       value="<?= $pv_height ?>">
              </div>
              <div class="size-preview-hint">
                Preview: <strong id="size-preview">&mdash; &times; &mdash; ft</strong>
              </div>
            </div>

            <!-- Color -->
            <div class="mb-3">
              <label for="color" class="form-label-custom">Color</label>
              <input type="text" id="color" name="color" class="input-custom"
                     placeholder="e.g. Blue" value="<?= $pv_color ?>" required>
            </div>

            <hr class="form-divider">

            <!-- Quantity -->
            <div class="mb-1">
              <label for="quantity" class="form-label-custom">Quantity (stickers)</label>
              <div class="qty-row">
                <input type="number" id="quantity" name="quantity" class="input-custom"
                       min="1" max="<?= A4_SHEET_CAPACITY ?>"
                       value="<?= $pv_qty ?>" required>
                <span class="slots-pill <?= $slots_free > 3 ? 'slots-ok' : ($slots_free > 0 ? 'slots-warn' : 'slots-full') ?>"
                      id="slots-pill">
                  <?= $slots_free > 0
                      ? $slots_free . ' slot' . ($slots_free === 1 ? '' : 's') . ' free'
                      : 'Queue full' ?>
                </span>
              </div>
            </div>

            <!-- Capacity bar -->
            <div class="capacity-bar-wrap mb-4">
              <div class="capacity-bar-label">
                <span>A4 sheet capacity</span>
                <span id="cap-label"><?= $queue_count ?>/<?= A4_SHEET_CAPACITY ?></span>
              </div>
              <div class="capacity-bar">
                <div class="capacity-fill" id="cap-fill"
                     style="width:<?= round($queue_count / A4_SHEET_CAPACITY * 100) ?>%;
                            <?= $queue_count >= A4_SHEET_CAPACITY ? 'background:#dc2626' : ($queue_count >= 7 ? 'background:#d97706' : '') ?>">
                </div>
              </div>
              <div class="size-preview-hint mt-1" id="cap-msg" style="min-height:1.1em"></div>
            </div>

            <button type="submit" class="btn-primary-custom" id="btn-add-queue">
              + Add to Print Queue
            </button>

          </form>
        </div>
      </div>
    </div>

    <!-- ═══ RIGHT: Queue ══════════════════════════════════════════ -->
    <div class="col-md-7">
      <div class="queue-card">
        <div class="queue-card-header">
          <div>
            <span class="queue-title">Current Print Queue</span>
            <span class="queue-count-badge"><?= $queue_count ?>/<?= A4_SHEET_CAPACITY ?></span>
          </div>
          <a href="print_queue.php" class="btn-print-custom" id="btn-print-a4">
            &#x1F5A8; Print A4 Sheet
          </a>
        </div>

        <?php if (empty($queue_packets)): ?>
        <div class="queue-empty">
          <span class="empty-icon">&#x1F4CB;</span>
          <p>No packets in the queue yet.<br>Add some using the form on the left.</p>
        </div>
        <?php else: ?>
        <ul class="queue-list" id="queue-list">
          <?php foreach ($queue_packets as $idx => $pkt): ?>
          <li class="queue-item <?= in_array($pkt['qr_id'], $added_qr_ids, true) ? 'newly-added' : '' ?>" id="qi-<?= $pkt['id'] ?>">
            <div class="queue-item-index"><?= $idx + 1 ?></div>
            <div class="status-dot" title="In Warehouse"></div>
            <div class="queue-item-specs">
              <div class="queue-item-qr">
                <a href="qr_info.php?qr_id=<?= urlencode($pkt['qr_id']) ?>" title="Inspect Packet Details" class="text-decoration-none" style="color: inherit;">
                  <?= htmlspecialchars($pkt['qr_id']) ?> &#x2197;
                </a>
              </div>
              <div>
                <span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;"><?= !empty($pkt['category']) ? htmlspecialchars($pkt['category']) : 'Tarpaulin' ?></span>
                <?php if (!empty($pkt['brand'])): ?>
                <span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;"><?= htmlspecialchars($pkt['brand']) ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= (int)$pkt['gsm'] ?> GSM</span>
                <?php if (!empty($pkt['size']) && $pkt['size'] !== 'N/A' && $pkt['size'] !== '-'): ?>
                <span class="spec-pill"><?= htmlspecialchars($pkt['size']) ?> <?= strpos($pkt['size'], 'ft') === false ? 'ft' : '' ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= htmlspecialchars($pkt['color']) ?></span>
              </div>
            </div>
            <div class="queue-item-time">
              <?= date('d M, H:i', strtotime($pkt['created_at'])) ?>
            </div>
            <button type="button" class="queue-item-remove" title="Remove from queue"
                    onclick="removePacket(<?= $pkt['id'] ?>)">&times;</button>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<!-- Scripts: defer so they never block rendering -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<!-- Page-specific logic (needs PHP constants) — runs after DOM ready -->
<script>
(function () {
  'use strict';

  var CAPACITY  = <?= A4_SHEET_CAPACITY ?>;
  var FILLED    = <?= $queue_count ?>;
  var FREE      = <?= $slots_free ?>;

  var categoryEl = document.getElementById('category');
  var sizeGroup  = document.getElementById('size-group');
  var sizeLabel  = document.getElementById('size-label');
  var sizeSep    = document.getElementById('size-sep');
  var widthEl    = document.getElementById('size_width');
  var heightEl   = document.getElementById('size_height');
  var preview    = document.getElementById('size-preview');
  var qtyEl      = document.getElementById('quantity');
  var slotsPill  = document.getElementById('slots-pill');
  var capFill    = document.getElementById('cap-fill');
  var capLabel   = document.getElementById('cap-label');
  var capMsg     = document.getElementById('cap-msg');
  var submitBtn  = document.getElementById('btn-add-queue');


  /* Dynamic category field visibility & preview */
  function updateCategoryUI() {
    var cat = categoryEl ? categoryEl.value : 'Tarpaulin';
    if (cat === 'Tarpaulin') {
      if (sizeGroup) sizeGroup.style.display = 'block';
      if (sizeLabel) sizeLabel.textContent = 'Size (ft)';
      if (widthEl) { widthEl.style.display = 'inline-block'; widthEl.placeholder = 'Width'; widthEl.required = true; }
      if (sizeSep) sizeSep.style.display = 'inline';
      if (heightEl) { heightEl.style.display = 'inline-block'; heightEl.placeholder = 'Height'; heightEl.required = true; }
    } else if (cat === 'Tarpaulin Roll') {
      if (sizeGroup) sizeGroup.style.display = 'block';
      if (sizeLabel) sizeLabel.textContent = 'Roll Width (ft)';
      if (widthEl) { widthEl.style.display = 'inline-block'; widthEl.placeholder = 'Roll Width (e.g. 10)'; widthEl.required = true; }
      if (sizeSep) sizeSep.style.display = 'none';
      if (heightEl) { heightEl.style.display = 'none'; heightEl.required = false; }
    } else {
      // Punch or Bike Cover
      if (sizeGroup) sizeGroup.style.display = 'none';
      if (widthEl) widthEl.required = false;
      if (heightEl) heightEl.required = false;
    }
    updatePreview();
  }

  function updatePreview() {
    var cat = categoryEl ? categoryEl.value : 'Tarpaulin';
    var w = parseFloat(widthEl ? widthEl.value : 0), h = parseFloat(heightEl ? heightEl.value : 0);
    if (cat === 'Tarpaulin') {
      preview.textContent = (w > 0 && h > 0) ? w + ' × ' + h + ' ft'
                          : (w > 0)           ? w + ' × — ft'
                          : (h > 0)           ? '— × ' + h + ' ft'
                          : '— × — ft';
    } else if (cat === 'Tarpaulin Roll') {
      preview.textContent = (w > 0) ? w + ' ft Roll' : '— ft Roll';
    } else {
      preview.textContent = 'N/A (' + cat + ')';
    }
  }

  if (categoryEl) categoryEl.addEventListener('change', updateCategoryUI);
  if (widthEl) widthEl.addEventListener('input', updatePreview);
  if (heightEl) heightEl.addEventListener('input', updatePreview);
  updateCategoryUI();

  /* Capacity bar & qty validation */
  function updateCapacity() {
    var qty      = parseInt(qtyEl.value) || 0;
    var wouldUse = FILLED + qty;
    var pct      = Math.min(wouldUse / CAPACITY * 100, 100);
    var barColor = wouldUse > CAPACITY   ? '#dc2626'
                 : wouldUse >= CAPACITY  ? '#d97706'
                 : wouldUse >= CAPACITY * 0.7 ? '#d97706'
                 : '';                    /* default gradient from CSS */

    capFill.style.width      = pct + '%';
    capFill.style.background = barColor || '';
    capLabel.textContent     = Math.min(wouldUse, CAPACITY) + '/' + CAPACITY;

    /* Slots pill */
    slotsPill.className = 'slots-pill';
    if (FREE <= 0) {
      slotsPill.textContent = 'Queue full';
      slotsPill.classList.add('slots-full');
    } else if (FREE <= 3) {
      slotsPill.textContent = FREE + ' slot' + (FREE === 1 ? '' : 's') + ' free';
      slotsPill.classList.add('slots-warn');
    } else {
      slotsPill.textContent = FREE + ' slots free';
      slotsPill.classList.add('slots-ok');
    }

    /* Inline message */
    capMsg.style.color = '';
    if (FREE <= 0) {
      capMsg.textContent = 'Queue is full — print the current sheet first.';
      capMsg.style.color = '#7f1d1d';
    } else if (qty > FREE) {
      capMsg.textContent = 'Exceeds free slots. Max you can add: ' + FREE + '.';
      capMsg.style.color = '#713f12';
    } else if (qty > 0 && wouldUse === CAPACITY) {
      capMsg.textContent = 'This will fill the sheet exactly — ready to print!';
      capMsg.style.color = '#14532d';
    } else {
      capMsg.textContent = '';
    }

    submitBtn.disabled = (qty < 1 || qty > FREE || FREE <= 0);
  }
  qtyEl.addEventListener('input', updateCapacity);
  updateCapacity();

  /* Scroll first newly-added item into view */
  var firstNew = document.querySelector('.queue-item.newly-added');
  if (firstNew) firstNew.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

  /* ── Remove packet from queue via AJAX ── */
  window.removePacket = function(packetId) {
    if (!confirm('Remove this packet from the queue?')) return;

    var formData = new FormData();
    formData.append('packet_id', packetId);

    fetch('api/remove_packet.php', { method: 'POST', body: formData })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) {
          // Remove the DOM element with animation
          var el = document.getElementById('qi-' + packetId);
          if (el) {
            el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateX(30px)';
            setTimeout(function() {
              el.remove();
              // Update counters
              FILLED--;
              FREE++;
              updateCapacity();
              // Update badge
              var badge = document.querySelector('.queue-count-badge');
              if (badge) badge.textContent = FILLED + '/' + CAPACITY;
              // Re-index remaining items
              var items = document.querySelectorAll('.queue-item-index');
              items.forEach(function(item, i) { item.textContent = i + 1; });
              // Show empty state if needed
              var list = document.getElementById('queue-list');
              if (list && list.children.length === 0) {
                location.reload();
              }
            }, 300);
          }
        } else {
          alert(data.message || 'Failed to remove packet.');
        }
      })
      .catch(function() { alert('Network error.'); });
  };

})();
</script>
</body>
</html>