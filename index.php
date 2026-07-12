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

    // Breakdown of available warehouse inventory
    $stmtWhBreakdown = $pdo->query(
        "SELECT COALESCE(category, 'Tarpaulin') AS category, 
                COALESCE(brand, 'Esslene') AS brand, 
                gsm, size, color, COUNT(*) AS stock 
         FROM packets 
         WHERE status = 'warehouse' 
         GROUP BY COALESCE(category, 'Tarpaulin'), COALESCE(brand, 'Esslene'), gsm, size, color 
         ORDER BY stock DESC, gsm ASC"
    );
    $wh_breakdown = $stmtWhBreakdown->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $produced_today = 0;
    $received_today = 0;
    $dispatched_today = 0;
    $remaining_today = 0;
    $wh_total = 0;
    $wh_breakdown = [];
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
    transition: transform 0.2s ease, box-shadow 0.2s ease;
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
  
  /* Inventory breakdown table card */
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
  
  .module-grid {
    margin-top: 2.5rem;
  }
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
  .module-card .card-icon {
    font-size: 2.2rem;
    margin-bottom: 0.75rem;
  }
  .module-card .card-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--gray-900);
    margin-bottom: 0.25rem;
  }
  .module-card .card-subtitle {
    font-size: 0.85rem;
    color: var(--gray-600);
  }

  /* ═══ DARK MODE COMPATIBILITY FOR DASHBOARD ═══ */
  [data-theme="dark"] .section-heading {
    color: var(--primary-light);
  }
  [data-theme="dark"] .stat-card {
    background: var(--gray-100);
    border-color: var(--gray-200);
  }
  [data-theme="dark"] .stat-card-label {
    color: var(--gray-400);
  }
  [data-theme="dark"] .stat-card-number.stat-produced { color: #818cf8 !important; }
  [data-theme="dark"] .stat-card-number.stat-received { color: #34d399 !important; }
  [data-theme="dark"] .stat-card-number.stat-dispatched { color: #60a5fa !important; }
  [data-theme="dark"] .stat-card-number.stat-remaining { color: #fbbf24 !important; }

  [data-theme="dark"] .stat-icon.icon-produced { background: rgba(99,102,241,0.2) !important; color: #818cf8 !important; }
  [data-theme="dark"] .stat-icon.icon-received { background: rgba(16,185,129,0.2) !important; color: #34d399 !important; }
  [data-theme="dark"] .stat-icon.icon-dispatched { background: rgba(59,130,246,0.2) !important; color: #60a5fa !important; }
  [data-theme="dark"] .stat-icon.icon-remaining { background: rgba(245,158,11,0.2) !important; color: #fbbf24 !important; }

  [data-theme="dark"] .inventory-card {
    background: var(--gray-100);
    border-color: var(--gray-200);
  }
  [data-theme="dark"] .inventory-header {
    background: var(--gray-200);
    border-bottom-color: var(--gray-300);
    color: var(--gray-900);
  }
  [data-theme="dark"] .module-card {
    background: var(--gray-100);
    border-color: var(--gray-200);
  }
  [data-theme="dark"] .module-card:hover {
    background: var(--gray-200);
    border-color: var(--primary-light);
  }
  [data-theme="dark"] .module-card .card-title {
    color: var(--gray-900);
  }
  [data-theme="dark"] .module-card .card-subtitle {
    color: var(--gray-400);
  }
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
      <!-- Produced Today -->
      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div>
            <div class="stat-card-label">Produced Today</div>
            <div class="stat-card-number stat-produced" style="color: #6366f1;"><?= number_format($produced_today) ?></div>
            <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">New QR packets printed</div>
          </div>
          <div class="stat-icon icon-produced" style="background: #e0e7ff; color: #4f46e5;">&#x1F5B8;</div>
        </div>
      </div>

      <!-- Received in Warehouse Today -->
      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div>
            <div class="stat-card-label">Received in Warehouse</div>
            <div class="stat-card-number stat-received" style="color: #059669;"><?= number_format($received_today) ?></div>
            <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">Scanned into stock today</div>
          </div>
          <div class="stat-icon icon-received" style="background: #d1fae5; color: #059669;">&#x1F3E2;</div>
        </div>
      </div>

      <!-- Dispatched Today -->
      <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
          <div>
            <div class="stat-card-label">Dispatched Today</div>
            <div class="stat-card-number stat-dispatched" style="color: #2563eb;"><?= number_format($dispatched_today) ?></div>
            <div style="font-size: 0.75rem; color: var(--gray-500); margin-top: 2px;">Fulfilled customer orders</div>
          </div>
          <div class="stat-icon icon-dispatched" style="background: #dbeafe; color: #2563eb;">&#x1F69A;</div>
        </div>
      </div>

      <!-- Remaining in Warehouse Today -->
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

  <!-- SECTION B: Live Warehouse Inventory -->
  <div class="mb-5">
    <div class="section-heading">
      <span>&#x1F4E6; Section B: Live Warehouse Inventory</span>
      <span class="badge bg-success ms-2" style="font-size: 0.75rem; font-weight: 600;">Real-time Available Stock: <?= number_format($wh_total) ?> Packets</span>
    </div>

    <div class="inventory-card">
      <div class="inventory-header">
        <span>Available Stock Breakdown (Only packets in 'Warehouse' status)</span>
        <a href="warehouse_receiving.php" class="btn btn-sm btn-primary" style="font-weight: 700;">+ Receive Packets</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4">Product Category</th>
              <th>Brand</th>
              <th>GSM</th>
              <th>Size (ft)</th>
              <th>Color</th>
              <th class="text-end pe-4">Available Stock</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($wh_breakdown)): ?>
            <tr>
              <td colspan="6" class="text-center py-4 text-muted font-monospace">
                No packets are currently available in Warehouse inventory.<br>
                <small class="text-secondary">(Scan newly produced stickers via Warehouse Receiving to add to inventory)</small>
              </td>
            </tr>
            <?php else: ?>
              <?php foreach ($wh_breakdown as $row): ?>
              <tr>
                <td class="ps-4 font-weight-bold">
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
    </div>
  </div>

  <!-- MODULE NAVIGATION GRID -->
  <div class="module-grid">
    <div class="section-heading">
      <span>&#x2699; System Modules</span>
    </div>
    
    <div class="row g-4">
      <!-- QR Generate -->
      <div class="col-6 col-md-4 col-lg-2">
        <a href="generate.php" class="module-card">
          <span class="card-icon">&#x1F5B8;</span>
          <div class="card-title">QR Generate</div>
          <div class="card-subtitle">Production batch printing</div>
        </a>
      </div>

      <!-- Warehouse Receiving (NEW) -->
      <div class="col-6 col-md-4 col-lg-2">
        <a href="warehouse_receiving.php" class="module-card" style="border: 2px solid var(--success);">
          <span class="card-icon">&#x1F3E2;</span>
          <div class="card-title" style="color: var(--success);">WH Receiving</div>
          <div class="card-subtitle">Scan into stock</div>
        </a>
      </div>

      <!-- QR Lookup -->
      <div class="col-6 col-md-4 col-lg-2">
        <a href="qr_info.php" class="module-card">
          <span class="card-icon">&#x1F50D;</span>
          <div class="card-title">QR Lookup</div>
          <div class="card-subtitle">Packet lifecycle inspect</div>
        </a>
      </div>

      <!-- Dispatch Order -->
      <div class="col-6 col-md-4 col-lg-2">
        <a href="dispatch_order.php" class="module-card">
          <span class="card-icon">&#x1F4CB;</span>
          <div class="card-title">Dispatch Order</div>
          <div class="card-subtitle">Party smart dispatch</div>
        </a>
      </div>

      <!-- History -->
      <div class="col-6 col-md-4 col-lg-2">
        <a href="history.php" class="module-card">
          <span class="card-icon">&#x1F4C2;</span>
          <div class="card-title">History</div>
          <div class="card-subtitle">Past dispatch logs</div>
        </a>
      </div>

      <!-- Reports -->
      <div class="col-6 col-md-4 col-lg-2">
        <a href="reports.php" class="module-card">
          <span class="card-icon">&#x1F4CA;</span>
          <div class="card-title">Reports</div>
          <div class="card-subtitle">Analytics overview</div>
        </a>
      </div>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>
</body>
</html>