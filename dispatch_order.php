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
        $error_message = "Customer / Party Name cannot be empty.";
    } elseif (!is_array($items) || count($items) === 0) {
        $error_message = "No items in the dispatch queue. Add at least one material line item.";
    } else {
        try {
            $pdo->beginTransaction();

            // Ensure Party exists in parties table
            $stmtParty = $pdo->prepare("INSERT IGNORE INTO parties (party_name) VALUES (?)");
            $stmtParty->execute([$customer_name]);

            // Calculate total target quantity across all line items
            $total_target_qty = 0;
            $valid_items = [];
            foreach ($items as $item) {
                $category = isset($item['category']) ? trim($item['category']) : 'Tarpaulin';
                $brand    = isset($item['brand']) && in_array(trim($item['brand']), ['Esslene', 'Essguard'], true) ? trim($item['brand']) : 'Esslene';
                $gsm      = isset($item['gsm'])      ? (int) $item['gsm']  : 0;
                $size     = isset($item['size'])     ? trim($item['size']) : 'N/A';
                $color    = isset($item['color'])    ? trim($item['color']): '';
                $qty      = isset($item['qty'])      ? (int) $item['qty']  : 0;

                if ($gsm > 0 && $color !== '' && $qty > 0) {
                    $valid_items[] = [
                        'category' => $category,
                        'brand'    => $brand,
                        'gsm'      => $gsm,
                        'size'     => $size,
                        'color'    => $color,
                        'qty'      => $qty
                    ];
                    $total_target_qty += $qty;
                }
            }

            if (count($valid_items) === 0) {
                $pdo->rollBack();
                $error_message = "No valid items found in the queue.";
            } else {
                // Insert Master Header Order in dispatch_orders
                $header_category = count($valid_items) === 1 ? $valid_items[0]['category'] : 'Tarpaulin';
                $header_brand    = count($valid_items) === 1 ? $valid_items[0]['brand']    : 'Esslene';
                $header_gsm      = count($valid_items) === 1 ? $valid_items[0]['gsm']      : 0;
                $header_size     = count($valid_items) === 1 ? $valid_items[0]['size']     : 'MULTIPLE';
                $header_color    = count($valid_items) === 1 ? $valid_items[0]['color']    : 'MULTIPLE';

                $stmtHeader = $pdo->prepare(
                    "INSERT INTO dispatch_orders (customer_name, category, brand, gsm, size, color, target_qty, scanned_qty, status)
                     VALUES (:customer_name, :category, :brand, :gsm, :size, :color, :target_qty, 0, 'pending')"
                );
                $stmtHeader->execute([
                    ':customer_name' => $customer_name,
                    ':category'      => $header_category,
                    ':brand'         => $header_brand,
                    ':gsm'           => $header_gsm,
                    ':size'          => $header_size,
                    ':color'         => $header_color,
                    ':target_qty'    => $total_target_qty
                ]);
                $new_order_id = $pdo->lastInsertId();

                // Insert every line item into dispatch_items
                $stmtItem = $pdo->prepare(
                    "INSERT INTO dispatch_items (order_id, category, brand, gsm, size, color, required_qty, scanned_qty)
                     VALUES (:order_id, :category, :brand, :gsm, :size, :color, :required_qty, 0)"
                );
                foreach ($valid_items as $vItem) {
                    $stmtItem->execute([
                        ':order_id'     => $new_order_id,
                        ':category'     => $vItem['category'],
                        ':brand'        => $vItem['brand'],
                        ':gsm'          => $vItem['gsm'],
                        ':size'         => $vItem['size'],
                        ':color'        => $vItem['color'],
                        ':required_qty' => $vItem['qty']
                    ]);
                }

                $pdo->commit();

                // Requirement 4: "After creating the order, open a continuous scanning screen."
                header("Location: party_scanner.php?order_id={$new_order_id}");
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error_message = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}

// ── FETCH EXISTING ORDERS & PARTIES ──────────────────────────────
try {
    $orders = $pdo->query(
        "SELECT o.id, o.customer_name, o.gsm, o.size, o.color, o.target_qty, o.scanned_qty, o.status, o.created_at, o.brand, o.category,
                (SELECT COUNT(*) FROM dispatch_items WHERE order_id = o.id) AS items_count
         FROM   dispatch_orders o
         ORDER  BY o.status ASC, o.created_at DESC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $parties = $pdo->query("SELECT * FROM parties ORDER BY party_name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $parties = [];
    $error_message = $error_message ?: "Could not load data: " . htmlspecialchars($e->getMessage());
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

          <!-- Customer / Party Selection (Requirement 1) -->
          <div class="mb-3">
            <label for="party_select" class="form-label-custom">Select Customer (Party)</label>
            <div class="d-flex gap-2">
              <select id="party_select" class="input-custom flex-grow-1" required>
                <option value="" disabled selected>-- Select Existing Party --</option>
                <?php foreach ($parties as $party): ?>
                <option value="<?= htmlspecialchars($party['party_name']) ?>"><?= htmlspecialchars($party['party_name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="button" class="btn-primary-custom m-0 px-3" id="btn-show-add-party" style="white-space: nowrap; font-size: 0.85rem;" title="Create New Customer Party">+ New Party</button>
            </div>
          </div>

          <!-- Quick Add Party Inline Card (hidden by default) -->
          <div id="add-party-box" class="p-3 mb-3" style="display:none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: var(--radius-md);">
            <div style="font-weight: 700; font-size: 0.9rem; color: var(--primary-dark); margin-bottom: 0.5rem;">Create New Customer Party</div>
            <div class="mb-2">
              <input type="text" id="new_party_name" class="input-custom" placeholder="Party / Company Name (Required)">
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <input type="text" id="new_contact_person" class="input-custom" placeholder="Contact Person (Opt)">
              </div>
              <div class="col-6">
                <input type="text" id="new_phone" class="input-custom" placeholder="Phone Number (Opt)">
              </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-sm btn-secondary" id="btn-cancel-party">Cancel</button>
              <button type="button" class="btn-primary-custom m-0 btn-sm" id="btn-save-party">Save Party</button>
            </div>
            <div id="party-save-msg" class="mt-2" style="font-size:0.8rem; font-weight:600;"></div>
          </div>

          <!-- Hidden input synced with party_select for confirm_order submission -->
          <input type="hidden" id="customer_name" value="">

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
                <?php if ($order['items_count'] > 0 || $order['size'] === 'MULTIPLE'): ?>
                <span class="spec-pill" style="background:#f3e8ff;color:#6b21a8;font-weight:700;">&#x1F4CB; Smart Party Order (<?= (int)$order['items_count'] ?> Line Items)</span>
                <?php else: ?>
                <span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;"><?= !empty($order['category']) ? htmlspecialchars($order['category']) : 'Tarpaulin' ?></span>
                <?php if (!empty($order['brand'])): ?>
                <span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;"><?= htmlspecialchars($order['brand']) ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= (int)$order['gsm'] ?> GSM</span>
                <?php if (!empty($order['size']) && $order['size'] !== 'N/A' && $order['size'] !== '-'): ?>
                <span class="spec-pill"><?= htmlspecialchars($order['size']) ?> <?= strpos($order['size'], 'ft') === false ? 'ft' : '' ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= htmlspecialchars($order['color']) ?></span>
                <?php endif; ?>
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
                <?php if ($order['items_count'] > 0 || $order['size'] === 'MULTIPLE'): ?>
                <a href="party_scanner.php?order_id=<?= $order['id'] ?>" class="btn-primary-custom mt-2" style="padding: 0.35rem 0.85rem; font-size:0.8rem; display:inline-block; background: var(--primary);">
                  ⚡ Continuous Scan
                </a>
                <?php else: ?>
                <a href="scanner.php?order_id=<?= $order['id'] ?>" class="btn-primary-custom mt-2" style="padding: 0.3rem 0.75rem; font-size:0.75rem; display:inline-block;">
                  Scan to Fulfill
                </a>
                <?php endif; ?>
              <?php elseif ($order['items_count'] > 0 || $order['size'] === 'MULTIPLE'): ?>
                <a href="party_scanner.php?order_id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-secondary mt-2" style="font-size:0.75rem;">
                  View Progress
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
  var partySelect  = document.getElementById('party_select');
  var btnShowAdd   = document.getElementById('btn-show-add-party');
  var addPartyBox  = document.getElementById('add-party-box');
  var btnCancelPty = document.getElementById('btn-cancel-party');
  var btnSavePty   = document.getElementById('btn-save-party');
  var newPtyName   = document.getElementById('new_party_name');
  var newContact   = document.getElementById('new_contact_person');
  var newPhone     = document.getElementById('new_phone');
  var partySaveMsg = document.getElementById('party-save-msg');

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

  // Sync party selection
  if (partySelect) {
    partySelect.addEventListener('change', function() {
      if (customerEl) customerEl.value = partySelect.value;
    });
  }

  // Quick Party Creation UI
  if (btnShowAdd && addPartyBox) {
    btnShowAdd.addEventListener('click', function() {
      addPartyBox.style.display = addPartyBox.style.display === 'none' ? 'block' : 'none';
      if (newPtyName && addPartyBox.style.display === 'block') newPtyName.focus();
    });
  }
  if (btnCancelPty && addPartyBox) {
    btnCancelPty.addEventListener('click', function() {
      addPartyBox.style.display = 'none';
      if (partySaveMsg) partySaveMsg.textContent = '';
    });
  }
  if (btnSavePty) {
    btnSavePty.addEventListener('click', function() {
      var name = newPtyName ? newPtyName.value.trim() : '';
      if (!name) {
        alert('Party / Company Name is required.');
        if (newPtyName) newPtyName.focus();
        return;
      }
      var contact = newContact ? newContact.value.trim() : '';
      var phone   = newPhone ? newPhone.value.trim() : '';

      if (partySaveMsg) {
        partySaveMsg.style.color = '#3b82f6';
        partySaveMsg.textContent = 'Saving party...';
      }

      var formData = new FormData();
      formData.append('action', 'create');
      formData.append('party_name', name);
      formData.append('contact_person', contact);
      formData.append('phone', phone);

      fetch('api/manage_parties.php', {
        method: 'POST',
        body: formData
      })
      .then(function(res) { return res.json(); })
      .then(function(data) {
        if (data.success) {
          if (partySelect) {
            var opt = document.createElement('option');
            opt.value = data.party.party_name;
            opt.textContent = data.party.party_name;
            partySelect.appendChild(opt);
            partySelect.value = data.party.party_name;
          }
          if (customerEl) customerEl.value = data.party.party_name;
          addPartyBox.style.display = 'none';
          if (newPtyName) newPtyName.value = '';
          if (newContact) newContact.value = '';
          if (newPhone) newPhone.value = '';
          if (partySaveMsg) partySaveMsg.textContent = '';
          alert('✔ Party created and selected: ' + data.party.party_name);
        } else {
          if (partySaveMsg) {
            partySaveMsg.style.color = '#ef4444';
            partySaveMsg.textContent = data.message || 'Failed to create party.';
          }
        }
      })
      .catch(function(err) {
        console.error(err);
        if (partySaveMsg) {
          partySaveMsg.style.color = '#ef4444';
          partySaveMsg.textContent = 'Network error while saving party.';
        }
      });
    });
  }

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
    var customer = partySelect && partySelect.value ? partySelect.value.trim() : (customerEl ? customerEl.value.trim() : '');
    var cat      = categoryEl ? categoryEl.value : 'Tarpaulin';
    var brand    = brandEl ? brandEl.value : 'Esslene';
    var gsm      = parseInt(gsmEl.value) || 0;
    var w        = parseFloat(widthEl.value) || 0;
    var h        = parseFloat(heightEl.value) || 0;
    var color    = colorEl.value.trim();
    var qty      = parseInt(qtyEl.value) || 0;

    if (!customer) { if (partySelect) partySelect.focus(); return alert('Please select or create a Customer (Party) first.'); }
    if (gsm <= 0)  { gsmEl.focus();      return alert('Enter a valid GSM.'); }
    if (cat === 'Tarpaulin' && (w <= 0 || h <= 0)) { widthEl.focus(); return alert('Enter valid Width and Height.'); }
    if (cat === 'Tarpaulin Roll' && w <= 0) { widthEl.focus(); return alert('Enter valid Roll Width.'); }
    if (!color)    { colorEl.focus();     return alert('Enter a Color.'); }
    if (qty <= 0)  { qtyEl.focus();      return alert('Quantity must be at least 1.'); }

    var size = (cat === 'Tarpaulin') ? w + 'x' + h : (cat === 'Tarpaulin Roll' ? '' + w : 'N/A');

    if (customerEl) customerEl.value = customer;

    queue.push({ id: nextId++, category: cat, brand: brand, gsm: gsm, size: size, color: color, qty: qty });
    renderQueue();

    // Lock party selection after first item
    if (partySelect) partySelect.disabled = true;
    if (btnShowAdd) btnShowAdd.disabled = true;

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
    var li = document.getElementById('dq-' + dqId);
    if (li) {
      li.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
      li.style.opacity = '0';
      li.style.transform = 'translateX(30px)';
    }
    setTimeout(function() {
      queue = queue.filter(function(item) { return item.id !== dqId; });
      renderQueue();
      // Unlock party selection if queue becomes empty
      if (queue.length === 0) {
        if (partySelect) partySelect.disabled = false;
        if (btnShowAdd) btnShowAdd.disabled = false;
      }
    }, 250);
  });

  // Confirm order
  confirmBtn.addEventListener('click', function() {
    if (queue.length === 0) return;
    var customer = partySelect && partySelect.value ? partySelect.value.trim() : (customerEl ? customerEl.value.trim() : '');
    if (!customer) return alert('Customer (Party) is not selected.');

    if (!confirm('Create Party-wise Smart Dispatch Order for "' + customer + '" with ' + queue.length + ' line item(s)?\n(You will be redirected straight to the Continuous Scanner screen!)')) return;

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
