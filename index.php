<?php
$page_title = 'Dashboard';
require_once 'config/db.php';
require_once 'includes/header.php';

// Fetch Section A: Today's Activity (Non-cumulative, resets every day)
try {
    $stmtProduced = $pdo->query("SELECT COUNT(*) AS total FROM packets WHERE DATE(created_at) = CURDATE()");
    $produced_today = (int)$stmtProduced->fetchColumn();

    $stmtReceived = $pdo->query("SELECT COUNT(*) AS total FROM packets WHERE warehouse_received_at IS NOT NULL AND DATE(warehouse_received_at) = CURDATE()");
    $received_today = (int)$stmtReceived->fetchColumn();

    $stmtDispatched = $pdo->query("SELECT COUNT(*) AS total FROM packets WHERE dispatched_at IS NOT NULL AND DATE(dispatched_at) = CURDATE()");
    $dispatched_today = (int)$stmtDispatched->fetchColumn();

    // Remaining in Warehouse Today = Received Today - Dispatched Today
    $remaining_today = max(0, $received_today - $dispatched_today);

    // Fetch Section B: Live Warehouse Inventory (Only status = 'warehouse')
    $stmtWhTotal = $pdo->query("SELECT COUNT(*) AS total FROM packets WHERE status = 'warehouse'");
    $wh_total = (int)$stmtWhTotal->fetchColumn();

    // Breakdown of available warehouse inventory (top 5 for summary)
    $stmtWhBreakdown = $pdo->query(
        "SELECT COALESCE(category, 'Tarpaulin') AS category,
                COALESCE(brand, 'Esslene') AS brand,
                gsm, size, color, COUNT(*) AS stock
         FROM packets
         WHERE status = 'warehouse'
         GROUP BY COALESCE(category, 'Tarpaulin'), COALESCE(brand, 'Esslene'), gsm, size, color
         ORDER BY stock DESC, gsm ASC
         LIMIT 6"
    );
    $wh_breakdown = $stmtWhBreakdown->fetchAll(PDO::FETCH_ASSOC);

    // Total distinct groups in warehouse
    $stmtWhGroups = $pdo->query("SELECT COUNT(DISTINCT CONCAT(COALESCE(category,'T'),'|',COALESCE(brand,'E'),'|',gsm,'|',size,'|',color)) FROM packets WHERE status='warehouse'");
    $wh_groups = (int)$stmtWhGroups->fetchColumn();

} catch (PDOException $e) {
    $produced_today = 0;
    $received_today = 0;
    $dispatched_today = 0;
    $remaining_today = 0;
    $wh_total = 0;
    $wh_breakdown = [];
    $wh_groups = 0;
    $db_error = $e->getMessage();
}
?>

<style>
  /* Dashboard specific styling */
  .dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem 1rem;
  }
  .section-heading {
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--primary-dark);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  .stat-card {
    background: #fff;
    border-radius: var(--radius-md);
    padding: 1.25rem 1.5rem;
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 100%;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  }

  /* ── Clickable stat cards ─────────────────────────── */
  a.stat-card-link {
    display: block;
    text-decoration: none;
    color: inherit;
    height: 100%;
  }
  a.stat-card-link .stat-card {
    cursor: pointer;
    position: relative;
    overflow: hidden;
  }
  a.stat-card-link .stat-card::after {
    content: '↗ View Details';
    position: absolute;
    bottom: 0.55rem;
    right: 0.85rem;
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    opacity: 0;
    transition: opacity 0.2s ease;
    color: var(--primary);
    text-transform: uppercase;
  }
  a.stat-card-link:hover .stat-card {
    transform: translateY(-4px);
    box-shadow: var(--card-shadow-hover);
    border-color: var(--primary-light);
  }
  a.stat-card-link:hover .stat-card::after {
    opacity: 1;
  }
  .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--card-shadow-hover);
  }
  .stat-card-label {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--gray-600);
    text-transform: uppercase;
    letter-spacing: 0.06em;
  }
  .stat-card-number {
    font-size: 2rem;
    font-weight: 800;
    margin-top: 0.25rem;
  }
  .stat-icon {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
  }

  /* Inventory card */
  .inventory-card {
    background: #fff;
    border-radius: var(--radius-md);
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    overflow: hidden;
  }
  .inventory-header {
    background: var(--gray-100);
    padding: 1rem 1.25rem;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid var(--gray-200);
  }
  .inventory-preview-footer {
    padding: 0.75rem 1.25rem;
    background: var(--gray-50);
    border-top: 1px solid var(--gray-100);
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.8rem;
    color: var(--gray-500);
  }

  .module-grid { margin-top: 2.5rem; }
  .module-card {
    background: #fff;
    border-radius: var(--radius-md);
    padding: 1.5rem;
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    text-decoration: none !important;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    height: 100%;
    transition: all 0.25s ease;
  }
  .module-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--card-shadow-hover);
    border-color: var(--primary-light);
  }
  .module-card .card-icon { font-size: 2.2rem; margin-bottom: 0.75rem; }
  .module-card .card-title { font-size: 1.1rem; font-weight: 700; color: var(--gray-900); margin-bottom: 0.25rem; }
  .module-card .card-subtitle { font-size: 0.85rem; color: var(--gray-600); }

  /* ── Activity Modal Styles ────────────────────────── */
  .activity-modal .modal-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: #fff;
    border-bottom: none;
    border-radius: var(--radius-md) var(--radius-md) 0 0;
  }
  .activity-modal .modal-header .btn-close { filter: invert(1); }
  .activity-modal .modal-title { font-weight: 800; font-size: 1rem; }
  .activity-modal .modal-body  { padding: 0; max-height: 72vh; overflow-y: auto; }

  .activity-group-row {
    border-bottom: 1px solid var(--gray-100);
  }
  .activity-group-header {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.75rem 1.1rem;
    cursor: pointer;
    transition: background 0.15s ease;
    flex-wrap: wrap;
  }
  .activity-group-header:hover { background: var(--primary-faint); }
  .activity-group-chevron {
    font-size: 0.75rem;
    color: var(--gray-400);
    transition: transform 0.22s ease;
    flex-shrink: 0;
    margin-left: auto;
  }
  .activity-group-header.open .activity-group-chevron { transform: rotate(90deg); }

  .activity-packets-list {
    display: none;
    background: var(--gray-50);
    border-top: 1px solid var(--gray-100);
  }
  .activity-packets-list.show { display: block; }

  .activity-packet-row {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.45rem 1.4rem 0.45rem 2rem;
    border-bottom: 1px solid var(--gray-100);
    font-size: 0.8rem;
  }
  .activity-packet-row:last-child { border-bottom: none; }
  .activity-packet-qr {
    font-family: var(--font-mono);
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--primary);
    flex: 1;
    min-width: 0;
    word-break: break-all;
  }
  .modal-loading {
    padding: 2.5rem;
    text-align: center;
    color: var(--gray-400);
    font-size: 0.9rem;
  }
  .modal-error {
    padding: 1.5rem;
    color: var(--danger);
    font-size: 0.85rem;
    text-align: center;
  }

  /* ═══ DARK MODE COMPATIBILITY FOR DASHBOARD ═══ */
  [data-theme="dark"] .section-heading { color: var(--primary-light); }
  [data-theme="dark"] .stat-card { background: var(--gray-100); border-color: var(--gray-200); }
  [data-theme="dark"] .stat-card-label { color: var(--gray-400); }
  [data-theme="dark"] .stat-card-number.stat-produced  { color: #818cf8 !important; }
  [data-theme="dark"] .stat-card-number.stat-received  { color: #34d399 !important; }
  [data-theme="dark"] .stat-card-number.stat-dispatched{ color: #60a5fa !important; }
  [data-theme="dark"] .stat-card-number.stat-remaining { color: #fbbf24 !important; }
  [data-theme="dark"] .stat-icon.icon-produced  { background: rgba(99,102,241,0.2) !important; color: #818cf8 !important; }
  [data-theme="dark"] .stat-icon.icon-received  { background: rgba(16,185,129,0.2) !important; color: #34d399 !important; }
  [data-theme="dark"] .stat-icon.icon-dispatched{ background: rgba(59,130,246,0.2)  !important; color: #60a5fa !important; }
  [data-theme="dark"] .stat-icon.icon-remaining { background: rgba(245,158,11,0.2)  !important; color: #fbbf24 !important; }
  [data-theme="dark"] .inventory-card  { background: var(--gray-100); border-color: var(--gray-200); }
  [data-theme="dark"] .inventory-header{ background: var(--gray-200); border-bottom-color: var(--gray-300); color: var(--gray-900); }
  [data-theme="dark"] .inventory-preview-footer { background: var(--gray-100); border-top-color: var(--gray-200); }
  [data-theme="dark"] .module-card  { background: var(--gray-100); border-color: var(--gray-200); }
  [data-theme="dark"] .module-card:hover { background: var(--gray-200); border-color: var(--primary-light); }
  [data-theme="dark"] .module-card .card-title    { color: var(--gray-900); }
  [data-theme="dark"] .module-card .card-subtitle { color: var(--gray-400); }
  [data-theme="dark"] a.stat-card-link:hover .stat-card { border-color: var(--primary-light); }
  [data-theme="dark"] .activity-group-header:hover { background: var(--gray-200); }
  [data-theme="dark"] .activity-packets-list { background: var(--gray-50); }
  [data-theme="dark"] .activity-group-row { border-bottom-color: var(--gray-200); }
  [data-theme="dark"] .activity-packet-row { border-bottom-color: var(--gray-200); }
</style>

<div class="dashboard-container">

  <?php if (isset($db_error)): ?>
  <div class="flash-error mb-4" role="alert">
    <span>&#x274C; Database Error: <?= htmlspecialchars($db_error) ?></span>
  </div>
  <?php endif; ?>

  <!-- SECTION A: Today's Activity (Non-cumulative, resets daily) -->
  <div class="mb-5">
    <div class="section-heading">
      <span>&#x1F4C5; Section A: Today's Activity (<?= date('d M Y') ?>)</span>
      <span class="badge bg-secondary ms-2" style="font-size: 0.75rem; font-weight: 600;">Resets Daily</span>
    </div>

    <div class="row g-4">
      <!-- Produced Today — CLICKABLE -->
      <div class="col-sm-6 col-xl-3">
        <a class="stat-card-link" href="#" data-bs-toggle="modal" data-bs-target="#modal-produced" id="card-produced">
          <div class="stat-card">
            <div>
              <div class="stat-card-label">Produced Today</div>
              <div class="stat-card-number stat-produced" style="color: #6366f1;"><?= number_format($produced_today) ?></div>
              <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">New QR packets printed</div>
            </div>
            <div class="stat-icon icon-produced" style="background: #e0e7ff; color: #4f46e5;">&#x1F5B8;</div>
          </div>
        </a>
      </div>

      <!-- Received in Warehouse Today — CLICKABLE -->
      <div class="col-sm-6 col-xl-3">
        <a class="stat-card-link" href="#" data-bs-toggle="modal" data-bs-target="#modal-received" id="card-received">
          <div class="stat-card">
            <div>
              <div class="stat-card-label">Received in Warehouse</div>
              <div class="stat-card-number stat-received" style="color: #059669;"><?= number_format($received_today) ?></div>
              <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">Scanned into stock today</div>
            </div>
            <div class="stat-icon icon-received" style="background: #d1fae5; color: #059669;">&#x1F3E2;</div>
          </div>
        </a>
      </div>

      <!-- Dispatched Today — CLICKABLE -->
      <div class="col-sm-6 col-xl-3">
        <a class="stat-card-link" href="#" data-bs-toggle="modal" data-bs-target="#modal-dispatched" id="card-dispatched">
          <div class="stat-card">
            <div>
              <div class="stat-card-label">Dispatched Today</div>
              <div class="stat-card-number stat-dispatched" style="color: #2563eb;"><?= number_format($dispatched_today) ?></div>
              <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">Fulfilled customer orders</div>
            </div>
            <div class="stat-icon icon-dispatched" style="background: #dbeafe; color: #2563eb;">&#x1F69A;</div>
          </div>
        </a>
      </div>

      <!-- Remaining in Warehouse Today — NON-CLICKABLE -->
      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div>
            <div class="stat-card-label">Remaining in Warehouse Today</div>
            <div class="stat-card-number stat-remaining" style="color: #d97706;"><?= number_format($remaining_today) ?></div>
            <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">Received today pending dispatch</div>
          </div>
          <div class="stat-icon icon-remaining" style="background: #fef3c7; color: #d97706;">&#x1F4E6;</div>
        </div>
      </div>
    </div>
  </div>

  <!-- SECTION B: Live Warehouse Inventory — Summary + Link -->
  <div class="mb-5">
    <div class="section-heading">
      <span>&#x1F4E6; Section B: Live Warehouse Inventory</span>
      <span class="badge bg-success ms-2" style="font-size: 0.75rem; font-weight: 600;">Available Stock: <?= number_format($wh_total) ?> Packets</span>
    </div>

    <div class="inventory-card">
      <div class="inventory-header">
        <span>Stock Snapshot — <?= $wh_groups ?> product group<?= $wh_groups !== 1 ? 's' : '' ?> in warehouse</span>
        <div class="d-flex gap-2">
          <a href="warehouse_receiving.php" class="btn btn-sm btn-outline-success" style="font-weight: 700;">+ Receive Packets</a>
          <a href="warehouse_inventory.php" class="btn btn-sm btn-primary" style="font-weight: 700;">&#x1F50D; Full Inventory</a>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4">Category</th>
              <th>Brand</th>
              <th>GSM</th>
              <th>Size (ft)</th>
              <th>Color</th>
              <th class="text-end pe-4">Stock</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($wh_breakdown)): ?>
            <tr>
              <td colspan="6" class="text-center py-4 text-muted font-monospace">
                No packets currently in Warehouse inventory.<br>
                <small class="text-secondary">(Scan via Warehouse Receiving to add stock)</small>
              </td>
            </tr>
            <?php else: ?>
              <?php foreach ($wh_breakdown as $row): ?>
              <tr>
                <td class="ps-4">
                  <span class="badge" style="background:#eef2ff;color:var(--primary);font-size:0.85rem;font-weight:700;">
                    <?= htmlspecialchars($row['category']) ?>
                  </span>
                </td>
                <td>
                  <span class="badge" style="background:#ecfdf5;color:#047857;font-size:0.85rem;font-weight:700;">
                    <?= htmlspecialchars($row['brand']) ?>
                  </span>
                </td>
                <td class="fw-bold"><?= (int)$row['gsm'] ?> GSM</td>
                <td class="font-monospace"><?= htmlspecialchars($row['size']) ?> <?= strpos($row['size'], 'ft') === false && $row['size'] !== 'N/A' && $row['size'] !== '-' ? 'ft' : '' ?></td>
                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['color']) ?></span></td>
                <td class="text-end pe-4">
                  <span class="badge bg-success px-3 py-2" style="font-size:0.95rem; font-weight:800;">
                    <?= number_format($row['stock']) ?> Pkts
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($wh_groups > 6): ?>
      <div class="inventory-preview-footer">
        <span>Showing top 6 of <?= $wh_groups ?> product groups</span>
        <a href="warehouse_inventory.php" class="btn btn-sm btn-outline-primary" style="font-size:0.78rem; font-weight:700;">View All &rarr;</a>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- MODULE NAVIGATION GRID -->
  <div class="module-grid">
    <div class="section-heading">
      <span>&#x2699; System Modules</span>
    </div>

    <div class="row g-4">
      <div class="col-6 col-md-4 col-lg-2">
        <a href="generate.php" class="module-card">
          <span class="card-icon">&#x1F5B8;</span>
          <div class="card-title">QR Generate</div>
          <div class="card-subtitle">Production batch printing</div>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="warehouse_receiving.php" class="module-card" style="border: 2px solid var(--success);">
          <span class="card-icon">&#x1F3E2;</span>
          <div class="card-title" style="color: var(--success);">WH Receiving</div>
          <div class="card-subtitle">Scan into stock</div>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="warehouse_inventory.php" class="module-card">
          <span class="card-icon">&#x1F4E6;</span>
          <div class="card-title">WH Inventory</div>
          <div class="card-subtitle">Browse &amp; search stock</div>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="qr_info.php" class="module-card">
          <span class="card-icon">&#x1F50D;</span>
          <div class="card-title">QR Lookup</div>
          <div class="card-subtitle">Packet lifecycle inspect</div>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="dispatch_order.php" class="module-card">
          <span class="card-icon">&#x1F4CB;</span>
          <div class="card-title">Dispatch Order</div>
          <div class="card-subtitle">Party smart dispatch</div>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="history.php" class="module-card">
          <span class="card-icon">&#x1F4C2;</span>
          <div class="card-title">Dispatch History</div>
          <div class="card-subtitle">Party-wise order logs</div>
        </a>
      </div>
    </div>
  </div>

</div>

<!-- ═══════════════════════════════════════════════════
     ACTIVITY MODALS (Produced / Received / Dispatched)
═══════════════════════════════════════════════════ -->

<!-- Produced Today Modal -->
<div class="modal fade activity-modal" id="modal-produced" tabindex="-1" aria-labelledby="modal-produced-title" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modal-produced-title">&#x1F5B8; Produced Today — Packet Breakdown</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="modal-produced-body">
        <div class="modal-loading">Loading…</div>
      </div>
    </div>
  </div>
</div>

<!-- Received Today Modal -->
<div class="modal fade activity-modal" id="modal-received" tabindex="-1" aria-labelledby="modal-received-title" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #059669, #34d399);">
        <h5 class="modal-title" id="modal-received-title">&#x1F3E2; Received in Warehouse Today — Breakdown</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="modal-received-body">
        <div class="modal-loading">Loading…</div>
      </div>
    </div>
  </div>
</div>

<!-- Dispatched Today Modal -->
<div class="modal fade activity-modal" id="modal-dispatched" tabindex="-1" aria-labelledby="modal-dispatched-title" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #1d4ed8, #60a5fa);">
        <h5 class="modal-title" id="modal-dispatched-title">&#x1F69A; Dispatched Today — Breakdown</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="modal-dispatched-body">
        <div class="modal-loading">Loading…</div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
(function() {
  'use strict';

  // ── Activity Modal Logic ────────────────────────────────────────
  var modalConfigs = [
    { modalId: 'modal-produced',   bodyId: 'modal-produced-body',   type: 'produced'   },
    { modalId: 'modal-received',   bodyId: 'modal-received-body',   type: 'received'   },
    { modalId: 'modal-dispatched', bodyId: 'modal-dispatched-body', type: 'dispatched' },
  ];

  function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = String(str || '');
    return d.innerHTML;
  }

  function renderActivityModal(bodyEl, data) {
    if (!data.success) {
      bodyEl.innerHTML = '<div class="modal-error">&#x274C; ' + escHtml(data.message || 'Failed to load data.') + '</div>';
      return;
    }
    if (!data.groups || data.groups.length === 0) {
      bodyEl.innerHTML = '<div class="modal-loading" style="padding:3rem;">No activity recorded for today.</div>';
      return;
    }

    var html = '<div style="padding: 0.6rem 1.1rem; background: var(--gray-100); font-size:0.78rem; color:var(--gray-500); font-weight:600; border-bottom:1px solid var(--gray-200);">'
             + data.groups.length + ' product group(s) &mdash; '
             + data.total + ' total packets &mdash; Click any row to expand individual packets'
             + '</div>';

    data.groups.forEach(function(grp, gi) {
      var sizeFmt = (grp.size && grp.size !== 'N/A' && grp.size !== '-')
        ? grp.size + (grp.size.indexOf('ft') === -1 ? ' ft' : '') : '';

      html += '<div class="activity-group-row">';

      // Group header (clickable)
      html += '<div class="activity-group-header" data-gi="' + gi + '">'
           + '<span class="badge" style="background:#eef2ff;color:var(--primary);font-size:0.8rem;font-weight:700;">' + escHtml(grp.category) + '</span>'
           + '<span class="badge" style="background:#ecfdf5;color:#047857;font-size:0.8rem;font-weight:700;">' + escHtml(grp.brand) + '</span>'
           + '<span class="spec-pill">' + escHtml(grp.gsm) + ' GSM</span>'
           + (sizeFmt ? '<span class="spec-pill">' + escHtml(sizeFmt) + '</span>' : '')
           + '<span class="spec-pill">' + escHtml(grp.color) + '</span>'
           + '<span class="badge bg-primary ms-1" style="font-size:0.8rem;">Qty: ' + grp.qty + '</span>'
           + '<span class="ms-2" style="font-size:0.75rem; color:var(--gray-500);">'
           + '&#x23F0; First: ' + escHtml(grp.first_time_fmt) + ' &nbsp;|&nbsp; Last: ' + escHtml(grp.last_time_fmt)
           + '</span>'
           + '<span class="activity-group-chevron">&#x25B6;</span>'
           + '</div>';

      // Packets sub-list
      html += '<div class="activity-packets-list" id="ag-' + gi + '">';
      if (grp.packets && grp.packets.length > 0) {
        grp.packets.forEach(function(pkt) {
          var statusColor = pkt.status === 'dispatched' ? '#059669'
                          : pkt.status === 'warehouse'  ? '#d97706' : 'var(--primary)';
          html += '<div class="activity-packet-row">'
               + '<span class="activity-packet-qr">' + escHtml(pkt.qr_id) + '</span>'
               + '<span style="font-size:0.75rem; color:var(--gray-500); white-space:nowrap;">'
               + escHtml(pkt.activity_date) + ' &nbsp; ' + escHtml(pkt.activity_time)
               + '</span>'
               + '<span class="badge" style="background:' + statusColor + '; color:#fff; font-size:0.72rem;">' + escHtml(pkt.status) + '</span>'
               + '</div>';
        });
      } else {
        html += '<div style="padding:0.6rem 2rem; font-size:0.8rem; color:var(--gray-400);">No packets in this group.</div>';
      }
      html += '</div>'; // end packets-list

      html += '</div>'; // end group-row
    });

    bodyEl.innerHTML = html;

    // Attach accordion toggle
    bodyEl.querySelectorAll('.activity-group-header').forEach(function(hdr) {
      hdr.addEventListener('click', function() {
        var gi   = hdr.getAttribute('data-gi');
        var list = document.getElementById('ag-' + gi);
        var isOpen = list.classList.contains('show');
        hdr.classList.toggle('open', !isOpen);
        if (isOpen) {
          list.classList.remove('show');
        } else {
          list.classList.add('show');
        }
      });
    });
  }

  var loadedTypes = {};

  modalConfigs.forEach(function(cfg) {
    var modalEl = document.getElementById(cfg.modalId);
    if (!modalEl) return;

    modalEl.addEventListener('show.bs.modal', function() {
      if (loadedTypes[cfg.type]) return; // already loaded
      var bodyEl = document.getElementById(cfg.bodyId);
      bodyEl.innerHTML = '<div class="modal-loading">&#x23F3; Loading activity data…</div>';

      fetch('api/dashboard_activity.php?type=' + cfg.type)
        .then(function(r) { return r.json(); })
        .then(function(data) {
          loadedTypes[cfg.type] = true;
          renderActivityModal(bodyEl, data);
        })
        .catch(function(err) {
          bodyEl.innerHTML = '<div class="modal-error">&#x274C; Network error. Please try again.</div>';
          console.error(err);
        });
    });

    // Reset cache on hide so data is fresh next open
    modalEl.addEventListener('hidden.bs.modal', function() {
      delete loadedTypes[cfg.type];
    });
  });

})();
</script>
</body>
</html>