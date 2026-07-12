<?php
// history.php — View past dispatches and completed orders
require_once 'config/db.php';

try {
    // Fetch recently dispatched packets
    $dispatched_packets = $pdo->query(
        "SELECT p.*, o.customer_name, o.id as order_id 
         FROM packets p 
         LEFT JOIN dispatch_orders o ON p.dispatch_order_id = o.id 
         WHERE p.status = 'dispatched' 
         ORDER BY COALESCE(p.dispatched_at, p.created_at) DESC 
         LIMIT 50"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Fetch orders history
    $orders_history = $pdo->query(
        "SELECT * FROM dispatch_orders 
         ORDER BY created_at DESC 
         LIMIT 30"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $dispatched_packets = [];
    $orders_history = [];
    $error_message = "Could not load history: " . htmlspecialchars($e->getMessage());
}

$page_title = 'Dispatch History';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';
?>

<div class="container py-4">

  <!-- Page Header -->
  <div class="page-header">
    <h1>Dispatch History</h1>
    <p>View past dispatched packets and customer order fulfillment logs.</p>
  </div>

  <?php if (isset($error_message)): ?>
  <div class="flash-error mb-4" role="alert">
    <span>&#x274C; <?= $error_message ?></span>
  </div>
  <?php endif; ?>

  <div class="row g-4 align-items-start">

    <!-- ═══ LEFT: Dispatched Packets Log ══════════════════════════ -->
    <div class="col-md-7">
      <div class="queue-card">
        <div class="queue-card-header">
          <div>
            <span class="queue-title">Recently Dispatched Packets</span>
            <span class="queue-count-badge"><?= count($dispatched_packets) ?></span>
          </div>
        </div>

        <?php if (empty($dispatched_packets)): ?>
        <div class="queue-empty">
          <span class="empty-icon">&#x1F4E4;</span>
          <p>No packets have been dispatched yet.</p>
        </div>
        <?php else: ?>
        <ul class="queue-list">
          <?php foreach ($dispatched_packets as $idx => $pkt): ?>
          <li class="queue-item">
            <div class="queue-item-index" style="background: var(--success); color: #fff;"><?= $idx + 1 ?></div>
            <div class="queue-item-specs" style="flex:1;">
              <div style="font-weight:700; color:var(--primary);">
                <a href="qr_info.php?qr_id=<?= urlencode($pkt['qr_id']) ?>" title="Inspect Packet Details" class="text-decoration-none">
                  <?= htmlspecialchars($pkt['qr_id']) ?> &#x2197;
                </a>
              </div>
              <div class="mt-1">
                <?php if (!empty($pkt['category'])): ?>
                <span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;"><?= htmlspecialchars($pkt['category']) ?></span>
                <?php endif; ?>
                <?php if (!empty($pkt['brand'])): ?>
                <span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;"><?= htmlspecialchars($pkt['brand']) ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= (int)$pkt['gsm'] ?> GSM</span>
                <?php if (!empty($pkt['size']) && $pkt['size'] !== 'N/A' && $pkt['size'] !== '-'): ?>
                <span class="spec-pill"><?= htmlspecialchars($pkt['size']) ?> <?= strpos($pkt['size'], 'ft') === false ? 'ft' : '' ?></span>
                <?php endif; ?>
                <span class="spec-pill"><?= htmlspecialchars($pkt['color']) ?></span>
              </div>
              <?php if (!empty($pkt['customer_name'])): ?>
              <div class="size-preview-hint mt-1">
                Order #<?= (int)$pkt['order_id'] ?> — <strong><?= htmlspecialchars($pkt['customer_name']) ?></strong>
              </div>
              <?php endif; ?>
              <?php if (!empty($pkt['warehouse_received_at'])): ?>
              <div style="font-size: 0.75rem; color: var(--gray-600); margin-top: 2px;">
                Received in WH: <?= date('d M, H:i', strtotime($pkt['warehouse_received_at'])) ?> <?= !empty($pkt['warehouse_operator']) ? 'by ' . htmlspecialchars($pkt['warehouse_operator']) : '' ?>
              </div>
              <?php endif; ?>
            </div>
            <div class="text-end ms-3">
              <span class="badge bg-success">Dispatched</span>
              <div class="queue-item-time mt-1">
                Dispatched: <?= $pkt['dispatched_at'] ? date('d M, H:i', strtotime($pkt['dispatched_at'])) : date('d M, H:i', strtotime($pkt['created_at'])) ?>
              </div>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>

    <!-- ═══ RIGHT: Orders Summary Log ═════════════════════════════ -->
    <div class="col-md-5">
      <div class="queue-card">
        <div class="queue-card-header">
          <div>
            <span class="queue-title">Order Log</span>
            <span class="queue-count-badge"><?= count($orders_history) ?></span>
          </div>
        </div>

        <?php if (empty($orders_history)): ?>
        <div class="queue-empty">
          <span class="empty-icon">&#x1F4CB;</span>
          <p>No orders recorded yet.</p>
        </div>
        <?php else: ?>
        <ul class="queue-list">
          <?php foreach ($orders_history as $order): ?>
          <li class="queue-item">
            <div class="queue-item-specs" style="flex:1;">
              <div style="font-weight:700; color:var(--primary);">
                #<?= $order['id'] ?> — <?= htmlspecialchars($order['customer_name']) ?>
              </div>
              <div class="mt-1">
                <?php if (!empty($order['category'])): ?>
                <span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;"><?= htmlspecialchars($order['category']) ?></span>
                <?php endif; ?>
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
            <div class="text-end ms-2">
              <div style="font-size:1rem; font-weight:700; color:<?= $order['scanned_qty'] >= $order['target_qty'] ? 'var(--success)' : 'var(--gray-700)' ?>">
                <?= $order['scanned_qty'] ?> / <?= $order['target_qty'] ?>
              </div>
              <div class="mt-1">
                <?php if ($order['status'] === 'completed' || $order['scanned_qty'] >= $order['target_qty']): ?>
                  <span class="badge bg-success">Completed</span>
                <?php elseif ($order['status'] === 'in_progress' || $order['scanned_qty'] > 0): ?>
                  <span class="badge bg-info text-dark">In Progress</span>
                <?php else: ?>
                  <span class="badge bg-warning text-dark">Pending</span>
                <?php endif; ?>
              </div>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>
</body>
</html>
