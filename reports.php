<?php
// reports.php — Analytics & Summaries
require_once 'config/db.php';

try {
    // Packets Status Summary
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM packets GROUP BY status");
    $packet_counts = ['production' => 0, 'warehouse' => 0, 'printed' => 0, 'dispatched' => 0];
    $total_packets = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $status = $row['status'] ?: 'warehouse';
        if (isset($packet_counts[$status])) {
            $packet_counts[$status] += (int)$row['count'];
        } else {
            $packet_counts['production'] += (int)$row['count'];
        }
        $total_packets += (int)$row['count'];
    }

    // Orders Summary
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM dispatch_orders GROUP BY status");
    $order_counts = ['pending' => 0, 'in_progress' => 0, 'completed' => 0];
    $total_orders = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $status = $row['status'] ?: 'pending';
        if (isset($order_counts[$status])) {
            $order_counts[$status] += (int)$row['count'];
        }
        $total_orders += (int)$row['count'];
    }

    // GSM & Size Breakdown
    $spec_breakdown = $pdo->query(
        "SELECT gsm, size, COUNT(*) as total, 
                SUM(CASE WHEN status = 'dispatched' THEN 1 ELSE 0 END) as dispatched
         FROM packets 
         GROUP BY gsm, size 
         ORDER BY total DESC 
         LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Could not load reports: " . htmlspecialchars($e->getMessage());
    $packet_counts = ['production' => 0, 'warehouse' => 0, 'printed' => 0, 'dispatched' => 0];
    $order_counts  = ['pending' => 0, 'in_progress' => 0, 'completed' => 0];
    $total_packets = 0;
    $total_orders  = 0;
    $spec_breakdown = [];
}

$page_title = 'Reports & Analytics';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';
?>

<div class="container py-4">

  <!-- Page Header -->
  <div class="page-header">
    <h1>Reports & Analytics</h1>
    <p>Real-time operational metrics for warehouse inventory, print queue, and dispatch fulfillment.</p>
  </div>

  <?php if (isset($error_message)): ?>
  <div class="flash-error mb-4" role="alert">
    <span>&#x274C; <?= $error_message ?></span>
  </div>
  <?php endif; ?>

  <!-- Summary Cards -->
  <div class="row g-4 mb-4">
    <!-- Packets Card -->
    <div class="col-md-6">
      <div class="queue-card h-100">
        <div class="queue-card-header">
          <span class="queue-title">&#x1F4E6; Packets Inventory Overview</span>
          <span class="queue-count-badge"><?= $total_packets ?> Total</span>
        </div>
        <div class="p-3">
          <div class="row text-center g-3">
            <div class="col-6 col-xl-3">
              <div class="p-3 rounded h-100" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color:var(--primary);"><?= $packet_counts['production'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">Production</div>
              </div>
            </div>
            <div class="col-6 col-xl-3">
              <div class="p-3 rounded h-100" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color:var(--warning);"><?= $packet_counts['warehouse'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">In Warehouse</div>
              </div>
            </div>
            <div class="col-6 col-xl-3">
              <div class="p-3 rounded h-100" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color:var(--info);"><?= $packet_counts['printed'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">Printed</div>
              </div>
            </div>
            <div class="col-6 col-xl-3">
              <div class="p-3 rounded h-100" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color:var(--success);"><?= $packet_counts['dispatched'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">Dispatched</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Orders Card -->
    <div class="col-md-6">
      <div class="queue-card h-100">
        <div class="queue-card-header">
          <span class="queue-title">&#x1F4CB; Dispatch Orders Overview</span>
          <span class="queue-count-badge"><?= $total_orders ?> Total</span>
        </div>
        <div class="p-3">
          <div class="row text-center g-3">
            <div class="col-4">
              <div class="p-3 rounded" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color:var(--warning);"><?= $order_counts['pending'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">Pending</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color: #0284c7;"><?= $order_counts['in_progress'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">In Progress</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded" style="background: var(--gray-100);">
                <div style="font-size:1.5rem; font-weight:800; color:var(--success);"><?= $order_counts['completed'] ?></div>
                <div style="font-size:0.8rem; font-weight:600; color:var(--gray-700);">Completed</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- GSM & Size Breakdown -->
  <div class="queue-card">
    <div class="queue-card-header">
      <span class="queue-title">Material Specification Breakdown (Top 10)</span>
      <span class="queue-count-badge"><?= count($spec_breakdown) ?> Specs</span>
    </div>
    <div class="p-3">
      <?php if (empty($spec_breakdown)): ?>
        <p class="text-center text-muted my-4">No packet data available for breakdown.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>GSM</th>
                <th>Dimensions (Size)</th>
                <th class="text-center">Total Packets Created</th>
                <th class="text-center">Total Dispatched</th>
                <th class="text-end">Fulfillment Rate</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($spec_breakdown as $row): 
                $rate = $row['total'] > 0 ? round(($row['dispatched'] / $row['total']) * 100, 1) : 0;
              ?>
              <tr>
                <td><span class="spec-pill"><?= (int)$row['gsm'] ?> GSM</span></td>
                <td><strong><?= htmlspecialchars($row['size']) ?> ft</strong></td>
                <td class="text-center"><?= (int)$row['total'] ?></td>
                <td class="text-center"><span class="badge bg-success"><?= (int)$row['dispatched'] ?></span></td>
                <td class="text-end">
                  <div class="d-flex align-items-center justify-content-end gap-2">
                    <span><?= $rate ?>%</span>
                    <div class="progress" style="width: 80px; height: 6px;">
                      <div class="progress-bar bg-success" role="progressbar" style="width: <?= $rate ?>%;"></div>
                    </div>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>
</body>
</html>
