<?php
// dispatch_order.php — Manager: Build a multi-item dispatch order queue, then confirm
require_once 'config/db.php';

$success_message = '';
$error_message   = '';

// ── FORM SUBMISSION: Confirm entire order queue ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_order') {
    $customer_name = isset($_POST['customer_name']) ? trim($_POST['customer_name']) : '';
    $items_json    = isset($_POST['items_json'])    ? $_POST['items_json']          : '[]';
    $items         = json_decode($items_json, true);

    if ($customer_name === '') {
        $error_message = "Customer Name cannot be empty.";
    } elseif (!is_array($items) || count($items) === 0) {
        $error_message = "No items in the dispatch queue. Add at least one item.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "INSERT INTO dispatch_orders (customer_name, category, brand, gsm, size, color, target_qty, status)
                 VALUES (:customer_name, :category, :brand, :gsm, :size, :color, :target_qty, 'pending')"
            );
            $count = 0;
            foreach ($items as $item) {
                $category = isset($item['category']) ? trim($item['category']) : 'Tarpaulin';
                $brand    = isset($item['brand']) && in_array(trim($item['brand']), ['Esslene', 'Essguard'], true) ? trim($item['brand']) : 'Esslene';
                $gsm      = isset($item['gsm'])      ? (int) $item['gsm']  : 0;
                $size     = isset($item['size'])     ? trim($item['size']) : 'N/A';
                $color    = isset($item['color'])    ? trim($item['color']): '';
                $qty      = isset($item['qty'])      ? (int) $item['qty']  : 0;
                if ($gsm > 0 && $color !== '' && $qty > 0) {
                    $stmt->execute([
                        ':customer_name' => $customer_name,
                        ':category'      => $category,
                        ':brand'         => $brand,
                        ':gsm'           => $gsm,
                        ':size'          => $size,
                        ':color'         => $color,
                        ':target_qty'    => $qty,
                    ]);
                    $count++;
                }
            }
            $pdo->commit();
            if ($count > 0) {
                $success_message = "&#x2705; Dispatch order created for <strong>" . htmlspecialchars($customer_name) . "</strong> with <strong>{$count} line item(s)</strong>.";
            } else {
                $error_message = "No valid items found in the queue.";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error_message = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}

// ── FETCH EXISTING ORDERS ────────────────────────────────────────
try {
    $orders = $pdo->query(
        "SELECT id, customer_name, gsm, size, color, target_qty, scanned_qty, status, created_at
         FROM   dispatch_orders
         ORDER  BY status ASC, created_at DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $error_message = $error_message ?: "Could not load orders: " . htmlspecialchars($e->getMessage());
}

// Page config for header
$page_title = 'Dispatch Order';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';
?>

<div class="container py-4">

  <!-- Page Header -->
  <div class="page-header">
    <h1>Dispatch Order Management</h1>
    <p>Build a dispatch order by adding multiple material items to the queue, then confirm.</p>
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
          <h5>Add Material to Queue</h5>
          <p>Specify one material line item at a time.</p>
        </div>
        <div class="p-4">

          <!-- Customer Name (shared across all items) -->
          <div class="mb-3">
            <label for="customer_name" class="form-label-custom">Customer Name</label>
            <input type="text" id="customer_name" class="input-custom"
                   placeholder="e.g. Acme Corp" required>
          </div>

          <!-- Product Category -->
          <div class="mb-3">
            <label for="category" class="form-label-custom">Product Category</label>
            <select id="category" class="input-custom" required>
              <option value="Tarpaulin" selected>Tarpaulin</option>
              <option value="Tarpaulin Roll">Tarpaulin Roll</option>
              <option value="Punch">Punch</option>
              <option value="Bike Cover">Bike Cover</option>
            </select>
          </div>

          <!-- Brand -->
          <div class="mb-3">
            <label for="brand" class="form-label-custom">Brand</label>
            <select id="brand" class="input-custom" required>
              <option value="Esslene" selected>Esslene</option>
              <option value="Essguard">Essguard</option>
            </select>
          </div>

          <hr class="form-divider">

          <!-- GSM -->
          <div class="mb-3">
            <label for="gsm" class="form-label-custom">Material GSM</label>
            <input type="number" id="gsm" class="input-custom"
                   placeholder="e.g. 120" min="1" required>
          </div>

          <!-- Size: dynamically toggled -->
          <div class="mb-3" id="size-group">
            <label class="form-label-custom" id="size-label">Size (ft)</label>
            <div class="size-row">
              <input type="number" id="size_width"
                     class="input-custom" placeholder="Width"
                     min="0.1" step="0.1" required>
              <span class="size-sep" id="size-sep">&#xD7;</span>
              <input type="number" id="size_height"
                     class="input-custom" placeholder="Height"
                     min="0.1" step="0.1" required>
            </div>
            <div class="size-preview-hint">
              Preview: <strong id="size-preview">&mdash; &times; &mdash; ft</strong>
            </div>
          </div>

          <!-- Color -->
          <div class="mb-3">
            <label for="color" class="form-label-custom">Color</label>
            <input type="text" id="color" class="input-custom"
                   placeholder="e.g. Blue" required>
          </div>

          <!-- Target Quantity -->
          <div class="mb-4">
            <label for="target_qty" class="form-label-custom">Target Quantity (packets)</label>
            <input type="number" id="target_qty" class="input-custom"
                   min="1" value="1" required>
          </div>

          <button type="button" class="btn-primary-custom" id="btn-add-to-queue" style="width:100%;">
            + Add to Dispatch Queue
          </button>

        </div>
      </div>
    </div>

    <!-- ═══ RIGHT: Queue + Orders ══════════════════════════════════ -->
    <div class="col-md-7">

      <!-- Dispatch Queue (client-side, pre-confirm) -->
      <div class="queue-card mb-4" id="dispatch-queue-card">
        <div class="queue-card-header">
          <div>
            <span class="queue-title">Dispatch Queue</span>
            <span class="queue-count-badge" id="queue-badge">0</span>
          </div>
          <button type="button" class="btn-print-custom" id="btn-confirm-order" disabled style="background:var(--success);">
            &#x2714; Confirm Dispatch Order
          </button>
        </div>

        <div class="queue-empty" id="queue-empty-msg">
          <span class="empty-icon">&#x1F4E6;</span>
          <p>Add material items from the form on the left.<br>You can add multiple sizes before confirming.</p>
        </div>

        <ul class="queue-list" id="dispatch-queue" style="display:none;"></ul>
      </div>

      <!-- Existing Orders (from DB) -->
      <div class="queue-card">
        <div class="queue-card-header">
          <div>
            <span class="queue-title">Existing Orders</span>
          </div>
        </div>

        <?php if (empty($orders)): ?>
        <div class="queue-empty">
          <span class="empty-icon">&#x1F4CB;</span>
          <p>No dispatch orders yet.</p>
        </div>
        <?php else: ?>
        <ul class="queue-list">
          <?php foreach ($orders as $order): ?>
          <li class="queue-item" style="<?= $order['status'] === 'completed' ? 'opacity: 0.7;' : '' ?>">
            <div class="queue-item-specs" style="flex:1;">
              <div style="font-weight:700; color:var(--primary); margin-bottom: 4px;">
                #<?= $order['id'] ?> — <?= htmlspecialchars($order['customer_name']) ?>
                <?php if ($order['status'] === 'completed' || $order['scanned_qty'] >= $order['target_qty']): ?>
                  <span class="badge bg-success ms-2">Completed</span>
                <?php elseif ($order['status'] === 'in_progress' || $order['scanned_qty'] > 0): ?>
                  <span class="badge bg-info text-dark ms-2">In Progress</span>
                <?php else: ?>
                  <span class="badge bg-warning text-dark ms-2">Pending</span>
                <?php endif; ?>
              </div>
              <div>
                <span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;"><?= !empty($order['category']) ? htmlspecialchars($order['category']) : 'Tarpaulin' ?></span>
                <?php if (!empty($order['brand'])): ?>
                <span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;"><?= htmlspecialchars($order['brand']) ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= (int)$order['gsm'] ?> GSM</span>
                <?php if (!empty($order['size']) && $order['size'] !== 'N/A' && $order['size'] !== '-'): ?>
                <span class="spec-pill"><?= htmlspecialchars($order['size']) ?> <?= strpos($order['size'], 'ft') === false ? 'ft' : '' ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= htmlspecialchars($order['color']) ?></span>
              </div>
              <div class="queue-item-time mt-1">
                Created: <?= date('d M, H:i', strtotime($order['created_at'])) ?>
              </div>
            </div>

            <div class="text-end ms-3">
              <div style="font-size:1.1rem; font-weight:700; color:<?= $order['scanned_qty'] >= $order['target_qty'] ? 'var(--success)' : 'var(--gray-700)' ?>">
                <?= $order['scanned_qty'] ?> / <?= $order['target_qty'] ?>
              </div>
              <div class="size-preview-hint">Scanned</div>
              <?php if ($order['status'] !== 'completed' && $order['scanned_qty'] < $order['target_qty']): ?>
                <a href="scanner.php?order_id=<?= $order['id'] ?>" class="btn-primary-custom mt-2" style="padding: 0.3rem 0.75rem; font-size:0.75rem; display:inline-block;">
                  Scan to Fulfill
                </a>
              <?php endif; ?>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>

    </div>

  </div>
</div>

<!-- Hidden form for final confirmation POST -->
<form id="confirm-form" method="POST" action="dispatch_order.php" style="display:none;">
  <input type="hidden" name="action" value="confirm_order">
  <input type="hidden" name="customer_name" id="confirm-customer">
  <input type="hidden" name="items_json" id="confirm-items">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
(function () {
  'use strict';

  var queue = [];
  var nextId = 0;

  // DOM refs
  var customerEl   = document.getElementById('customer_name');
  var categoryEl   = document.getElementById('category');
  var brandEl      = document.getElementById('brand');
  var gsmEl        = document.getElementById('gsm');
  var sizeGroup    = document.getElementById('size-group');
  var sizeLabel    = document.getElementById('size-label');
  var sizeSep      = document.getElementById('size-sep');
  var widthEl      = document.getElementById('size_width');
  var heightEl     = document.getElementById('size_height');
  var colorEl      = document.getElementById('color');
  var qtyEl        = document.getElementById('target_qty');
  var preview      = document.getElementById('size-preview');
  var addBtn       = document.getElementById('btn-add-to-queue');
  var confirmBtn   = document.getElementById('btn-confirm-order');
  var queueList    = document.getElementById('dispatch-queue');
  var queueEmpty   = document.getElementById('queue-empty-msg');
  var queueBadge   = document.getElementById('queue-badge');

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
      if (sizeGroup) sizeGroup.style.display = 'none';
      if (widthEl) widthEl.required = false;
      if (heightEl) heightEl.required = false;
    }
    updatePreview();
  }

  // Size preview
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
  widthEl.addEventListener('input', updatePreview);
  heightEl.addEventListener('input', updatePreview);

  function renderQueue() {
    queueList.innerHTML = '';
    if (queue.length === 0) {
      queueList.style.display = 'none';
      queueEmpty.style.display = '';
      confirmBtn.disabled = true;
      queueBadge.textContent = '0';
      return;
    }
    queueList.style.display = '';
    queueEmpty.style.display = 'none';
    confirmBtn.disabled = false;
    queueBadge.textContent = queue.length;

    queue.forEach(function(item, idx) {
      var li = document.createElement('li');
      li.className = 'queue-item newly-added';
      li.id = 'dq-' + item.id;
      var sizePill = (item.size && item.size !== 'N/A' && item.size !== '-') ? '<span class="spec-pill">' + item.size + ' ft</span>' : '';
      li.innerHTML = '<div class="queue-item-index">' + (idx + 1) + '</div>' +
        '<div class="queue-item-specs">' +
          '<div>' +
            '<span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;">' + escHtml(item.category) + '</span>' +
            '<span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;">' + escHtml(item.brand) + '</span>' +
            '<span class="spec-pill">' + item.gsm + ' GSM</span>' +
            sizePill +
            '<span class="spec-pill">' + escHtml(item.color) + '</span>' +
          '</div>' +
          '<div class="queue-item-time">Qty: <strong>' + item.qty + '</strong> packets</div>' +
        '</div>' +
        '<button type="button" class="queue-item-remove" title="Remove from queue" data-dq-id="' + item.id + '">&times;</button>';
      queueList.appendChild(li);
    });
  }

  function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  // Add to queue
  addBtn.addEventListener('click', function() {
    var customer = customerEl.value.trim();
    var cat      = categoryEl ? categoryEl.value : 'Tarpaulin';
    var brand    = brandEl ? brandEl.value : 'Esslene';
    var gsm      = parseInt(gsmEl.value) || 0;
    var w        = parseFloat(widthEl.value) || 0;
    var h        = parseFloat(heightEl.value) || 0;
    var color    = colorEl.value.trim();
    var qty      = parseInt(qtyEl.value) || 0;

    if (!customer) { customerEl.focus(); return alert('Enter the Customer Name first.'); }
    if (gsm <= 0)  { gsmEl.focus();      return alert('Enter a valid GSM.'); }
    if (cat === 'Tarpaulin' && (w <= 0 || h <= 0)) { widthEl.focus(); return alert('Enter valid Width and Height.'); }
    if (cat === 'Tarpaulin Roll' && w <= 0) { widthEl.focus(); return alert('Enter valid Roll Width.'); }
    if (!color)    { colorEl.focus();     return alert('Enter a Color.'); }
    if (qty <= 0)  { qtyEl.focus();      return alert('Quantity must be at least 1.'); }

    var size = (cat === 'Tarpaulin') ? w + 'x' + h : (cat === 'Tarpaulin Roll' ? '' + w : 'N/A');

    queue.push({ id: nextId++, category: cat, brand: brand, gsm: gsm, size: size, color: color, qty: qty });
    renderQueue();

    // Lock customer name after first item
    customerEl.disabled = true;

    // Clear material fields for next entry
    gsmEl.value = '';
    widthEl.value = '';
    heightEl.value = '';
    colorEl.value = '';
    qtyEl.value = '1';
    updatePreview();
    gsmEl.focus();
  });

  // Remove from queue (event delegation)
  queueList.addEventListener('click', function(e) {
    var btn = e.target.closest('.queue-item-remove');
    if (!btn) return;
    var dqId = parseInt(btn.getAttribute('data-dq-id'));
    // Animate out
    var li = document.getElementById('dq-' + dqId);
    if (li) {
      li.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
      li.style.opacity = '0';
      li.style.transform = 'translateX(30px)';
    }
    setTimeout(function() {
      queue = queue.filter(function(item) { return item.id !== dqId; });
      renderQueue();
      // Unlock customer name if queue becomes empty
      if (queue.length === 0) {
        customerEl.disabled = false;
      }
    }, 250);
  });

  // Confirm order
  confirmBtn.addEventListener('click', function() {
    if (queue.length === 0) return;
    var customer = customerEl.value.trim();
    if (!customer) return alert('Customer name is missing.');

    if (!confirm('Create dispatch order for "' + customer + '" with ' + queue.length + ' line item(s)?')) return;

    document.getElementById('confirm-customer').value = customer;
    document.getElementById('confirm-items').value = JSON.stringify(queue.map(function(item) {
      return { category: item.category, brand: item.brand, gsm: item.gsm, size: item.size, color: item.color, qty: item.qty };
    }));
    document.getElementById('confirm-form').submit();
  });

  updateCategoryUI();

})();
</script>
</body>
</html>
