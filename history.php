<?php
// history.php — Party-wise Dispatch History
require_once 'config/db.php';

try {
    // Fetch all dispatch orders, latest first, with packet count
    $orders_history = $pdo->query(
        "SELECT
            o.id,
            o.customer_name,
            o.gsm,
            o.size,
            o.color,
            o.target_qty,
            o.scanned_qty,
            o.status,
            o.created_at,
            o.brand,
            o.category,
            (SELECT COUNT(*) FROM packets p WHERE p.dispatch_order_id = o.id)     AS actual_packet_count,
            (SELECT COUNT(*) FROM dispatch_items di WHERE di.order_id = o.id)      AS line_items_count,
            (SELECT MAX(COALESCE(p2.dispatched_at, p2.created_at))
             FROM packets p2 WHERE p2.dispatch_order_id = o.id)                   AS last_dispatch_time
         FROM dispatch_orders o
         ORDER BY o.created_at DESC
         LIMIT 100"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Group orders by customer name
    $parties = [];
    foreach ($orders_history as $order) {
        $name = $order['customer_name'];
        if (!isset($parties[$name])) {
            $parties[$name] = [
                'name'         => $name,
                'orders'       => [],
                'total_packets'=> 0,
                'last_activity'=> null,
            ];
        }
        $parties[$name]['orders'][] = $order;
        $parties[$name]['total_packets'] += (int)$order['actual_packet_count'];
        $partyLastTime = $order['last_dispatch_time'] ?: $order['created_at'];
        if ($parties[$name]['last_activity'] === null || $partyLastTime > $parties[$name]['last_activity']) {
            $parties[$name]['last_activity'] = $partyLastTime;
        }
    }

    // Sort parties by most recent activity first
    uasort($parties, function($a, $b) {
        return strcmp($b['last_activity'] ?? '', $a['last_activity'] ?? '');
    });

} catch (PDOException $e) {
    $orders_history = [];
    $parties = [];
    $error_message = "Could not load history: " . htmlspecialchars($e->getMessage());
}

$page_title = 'Dispatch History';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';
?>

<style>
  /* ── Party-wise History Styles ─────────────────────────── */
  .history-container { max-width: 1100px; margin: 0 auto; padding: 0 1rem 3rem; }

  /* Party accordion card */
  .party-block {
    background: #fff;
    border-radius: var(--radius-md);
    box-shadow: var(--card-shadow);
    border: 1px solid var(--gray-200);
    margin-bottom: 1.25rem;
    overflow: hidden;
    transition: box-shadow 0.2s ease;
  }
  .party-block:hover { box-shadow: var(--card-shadow-hover); }

  .party-header {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    padding: 1rem 1.25rem;
    cursor: pointer;
    background: linear-gradient(135deg, #f0f4ff, #fafbff);
    border-bottom: 1px solid var(--gray-100);
    transition: background 0.15s ease;
    user-select: none;
  }
  .party-header:hover { background: var(--primary-faint); }

  .party-avatar {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem; font-weight: 800;
    flex-shrink: 0;
    letter-spacing: -0.02em;
  }

  .party-info { flex: 1; min-width: 0; }
  .party-name { font-size: 1rem; font-weight: 800; color: var(--brand-dark); }
  .party-meta { font-size: 0.78rem; color: var(--gray-500); margin-top: 2px; }

  .party-stats {
    display: flex; gap: 0.85rem; align-items: center;
    flex-wrap: wrap;
  }
  .party-stat-pill {
    font-size: 0.78rem; font-weight: 700;
    padding: 0.25rem 0.65rem;
    border-radius: 20px;
    white-space: nowrap;
  }

  .party-chevron {
    font-size: 1.1rem;
    color: var(--gray-400);
    transition: transform 0.25s ease;
    flex-shrink: 0;
  }
  .party-header.open .party-chevron { transform: rotate(180deg); }

  .party-orders-panel {
    display: none;
    background: #fafbff;
  }
  .party-orders-panel.show { display: block; }

  /* Order row */
  .order-row {
    border-bottom: 1px solid var(--gray-100);
    overflow: hidden;
  }
  .order-row:last-child { border-bottom: none; }

  .order-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.8rem 1.5rem;
    cursor: pointer;
    transition: background 0.15s ease;
    flex-wrap: wrap;
  }
  .order-header:hover { background: var(--gray-50); }

  .order-number {
    font-size: 0.78rem;
    font-weight: 800;
    color: var(--primary);
    background: var(--primary-faint);
    border: 1px solid #c7d2fe;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    font-family: var(--font-mono);
    white-space: nowrap;
  }
  .order-info { flex: 1; min-width: 0; }
  .order-title { font-size: 0.88rem; font-weight: 700; color: var(--gray-900); }
  .order-sub { font-size: 0.73rem; color: var(--gray-400); margin-top: 1px; }

  .order-meta-right { text-align: right; flex-shrink: 0; }
  .order-packet-count {
    font-size: 1rem; font-weight: 800;
    color: var(--primary);
  }
  .order-chevron {
    font-size: 0.9rem; color: var(--gray-400);
    transition: transform 0.22s ease;
    flex-shrink: 0;
  }
  .order-header.open .order-chevron { transform: rotate(90deg); }

  /* Order detail panel */
  .order-detail-panel {
    display: none;
    background: #fff;
    border-top: 1px solid var(--gray-100);
    padding: 0.75rem 1.5rem 0.75rem 2.5rem;
  }
  .order-detail-panel.show { display: block; }

  .detail-loading {
    color: var(--gray-400);
    font-size: 0.82rem;
    padding: 0.5rem 0;
  }

  /* Product group inside order */
  .prod-group {
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-sm);
    margin-bottom: 0.6rem;
    overflow: hidden;
  }
  .prod-group-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.55rem 0.85rem;
    cursor: pointer;
    background: var(--gray-50);
    transition: background 0.15s;
    flex-wrap: wrap;
  }
  .prod-group-header:hover { background: var(--primary-faint); }
  .prod-group-chevron {
    font-size: 0.72rem;
    color: var(--gray-400);
    transition: transform 0.2s;
    margin-left: auto;
    flex-shrink: 0;
  }
  .prod-group-header.open .prod-group-chevron { transform: rotate(90deg); }

  .prod-packets-list {
    display: none;
    background: var(--gray-50);
    border-top: 1px solid var(--gray-100);
  }
  .prod-packets-list.show { display: block; }

  .prod-packet-row {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.38rem 0.85rem 0.38rem 1.1rem;
    border-bottom: 1px solid var(--gray-100);
    font-size: 0.78rem;
  }
  .prod-packet-row:last-child { border-bottom: none; }
  .prod-packet-qr {
    font-family: var(--font-mono);
    font-weight: 600;
    color: var(--primary);
    flex: 1;
    min-width: 0;
    word-break: break-all;
  }

  /* Empty/filter states */
  .history-empty {
    text-align: center;
    padding: 4rem 1rem;
    color: var(--gray-400);
  }
  .history-empty .big-icon { font-size: 3rem; margin-bottom: 0.75rem; display: block; opacity: 0.5; }

  /* Summary bar */
  .history-summary {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 1.25rem;
    padding: 0.75rem 1rem;
    background: #fff;
    border-radius: var(--radius-sm);
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    font-size: 0.82rem;
  }

  /* ── DARK MODE ─────────────────────────────────── */
  [data-theme="dark"] .party-block  { background: var(--gray-100); border-color: var(--gray-200); }
  [data-theme="dark"] .party-header { background: linear-gradient(135deg, var(--gray-200), var(--gray-100)); border-bottom-color: var(--gray-200); }
  [data-theme="dark"] .party-header:hover { background: var(--gray-300); }
  [data-theme="dark"] .party-name   { color: var(--gray-900); }
  [data-theme="dark"] .party-meta   { color: var(--gray-400); }
  [data-theme="dark"] .party-orders-panel { background: var(--gray-100); }
  [data-theme="dark"] .order-header { color: var(--gray-900); }
  [data-theme="dark"] .order-header:hover { background: var(--gray-200); }
  [data-theme="dark"] .order-row    { border-bottom-color: var(--gray-200); }
  [data-theme="dark"] .order-title  { color: var(--gray-900); }
  [data-theme="dark"] .order-detail-panel { background: var(--gray-100); border-top-color: var(--gray-200); }
  [data-theme="dark"] .prod-group   { border-color: var(--gray-300); }
  [data-theme="dark"] .prod-group-header { background: var(--gray-200); }
  [data-theme="dark"] .prod-group-header:hover { background: var(--gray-300); }
  [data-theme="dark"] .prod-packets-list { background: var(--gray-100); border-top-color: var(--gray-200); }
  [data-theme="dark"] .prod-packet-row  { border-bottom-color: var(--gray-200); }
  [data-theme="dark"] .history-summary  { background: var(--gray-100); border-color: var(--gray-200); color: var(--gray-700); }
</style>

<div class="container py-4 history-container">

  <!-- Page Header -->
  <div class="page-header">
    <h1>&#x1F4CB; Dispatch History</h1>
    <p>Party-wise view of all dispatch orders and fulfilled packets.</p>
  </div>

  <?php if (isset($error_message)): ?>
  <div class="flash-error mb-4" role="alert">
    <span>&#x274C; <?= $error_message ?></span>
  </div>
  <?php endif; ?>

  <?php if (empty($parties)): ?>
  <div class="history-empty">
    <span class="big-icon">&#x1F4E4;</span>
    <p>No dispatch orders have been created yet.</p>
    <a href="dispatch_order.php" class="btn btn-primary mt-3">Create First Dispatch Order</a>
  </div>
  <?php else: ?>

  <!-- Summary bar -->
  <div class="history-summary">
    <span>&#x1F465; <strong><?= count($parties) ?></strong> customer<?= count($parties) !== 1 ? 's' : '' ?></span>
    <span style="color:var(--gray-300);">|</span>
    <span>&#x1F4CB; <strong><?= count($orders_history) ?></strong> total order<?= count($orders_history) !== 1 ? 's' : '' ?></span>
    <span style="color:var(--gray-300);">|</span>
    <span>&#x1F4E6; <strong><?= array_sum(array_column($parties, 'total_packets')) ?></strong> packets dispatched</span>
  </div>

  <!-- Party Accordion List -->
  <?php $partyIdx = 0; foreach ($parties as $partyName => $party): $partyIdx++; ?>
  <?php
    $initial = strtoupper(mb_substr(trim($partyName), 0, 1));
    $orderCount = count($party['orders']);
    $completedCount = count(array_filter($party['orders'], fn($o) => $o['status'] === 'completed' || $o['actual_packet_count'] >= $o['target_qty']));
    $lastActFmt = $party['last_activity'] ? date('d M Y, H:i', strtotime($party['last_activity'])) : '—';
  ?>
  <div class="party-block" id="party-block-<?= $partyIdx ?>">

    <!-- Party Header -->
    <div class="party-header" id="party-hdr-<?= $partyIdx ?>" onclick="toggleParty(<?= $partyIdx ?>)">
      <div class="party-avatar"><?= htmlspecialchars($initial) ?></div>
      <div class="party-info">
        <div class="party-name"><?= htmlspecialchars($partyName) ?></div>
        <div class="party-meta">Last activity: <?= $lastActFmt ?></div>
      </div>
      <div class="party-stats">
        <span class="party-stat-pill" style="background:#eef2ff; color:var(--primary); border:1px solid #c7d2fe;">
          <?= $orderCount ?> Order<?= $orderCount !== 1 ? 's' : '' ?>
        </span>
        <span class="party-stat-pill" style="background:#d1fae5; color:#065f46; border:1px solid #6ee7b7;">
          <?= number_format($party['total_packets']) ?> Packets
        </span>
        <?php if ($completedCount === $orderCount && $orderCount > 0): ?>
        <span class="party-stat-pill" style="background:#d1fae5; color:#065f46; border:1px solid #6ee7b7;">&#x2714; All Completed</span>
        <?php elseif ($completedCount > 0): ?>
        <span class="party-stat-pill" style="background:#fef3c7; color:#92400e; border:1px solid #fcd34d;"><?= $completedCount ?>/<?= $orderCount ?> Completed</span>
        <?php endif; ?>
      </div>
      <span class="party-chevron">&#x25BC;</span>
    </div>

    <!-- Party Orders Panel -->
    <div class="party-orders-panel" id="party-panel-<?= $partyIdx ?>">
      <?php $orderIdx = 0; foreach ($party['orders'] as $order): $orderIdx++; ?>
      <?php
        $isComplete  = ($order['status'] === 'completed' || $order['actual_packet_count'] >= $order['target_qty']);
        $isInProgress= (!$isComplete && $order['actual_packet_count'] > 0);
        $statusLabel = $isComplete ? 'Completed' : ($isInProgress ? 'In Progress' : 'Pending');
        $statusClass = $isComplete ? 'bg-success' : ($isInProgress ? 'bg-info text-dark' : 'bg-warning text-dark');
        $dispTime    = $order['last_dispatch_time'] ?: $order['created_at'];
        $dispTimeFmt = $dispTime ? date('d M Y, H:i', strtotime($dispTime)) : '—';
        $isMulti     = ($order['line_items_count'] > 0 || $order['size'] === 'MULTIPLE');
        $uniqueId    = 'ord-' . $partyIdx . '-' . $orderIdx;
      ?>
      <div class="order-row">
        <div class="order-header" id="ohdr-<?= $uniqueId ?>"
             onclick="toggleOrder('<?= $uniqueId ?>', <?= $order['id'] ?>)">

          <span class="order-number">#<?= $order['id'] ?></span>

          <div class="order-info">
            <div class="order-title">
              <?php if ($isMulti): ?>
                <span>&#x1F4CB; Smart Party Order</span>
                <span class="badge bg-light text-dark border ms-1" style="font-size:0.72rem;"><?= (int)$order['line_items_count'] ?> line item<?= $order['line_items_count'] != 1 ? 's' : '' ?></span>
              <?php else: ?>
                <?php if (!empty($order['category'])): ?>
                <span class="badge" style="background:#eef2ff;color:var(--primary);font-size:0.75rem;"><?= htmlspecialchars($order['category']) ?></span>
                <?php endif; ?>
                <?php if (!empty($order['brand'])): ?>
                <span class="badge" style="background:#ecfdf5;color:#047857;font-size:0.75rem;"><?= htmlspecialchars($order['brand']) ?></span>
                <?php endif; ?>
                <?php if ($order['gsm']): ?><span class="spec-pill"><?= (int)$order['gsm'] ?> GSM</span><?php endif; ?>
                <?php if (!empty($order['size']) && $order['size'] !== 'N/A' && $order['size'] !== '-'): ?>
                <span class="spec-pill"><?= htmlspecialchars($order['size']) ?><?= strpos($order['size'],'ft') === false ? ' ft' : '' ?></span>
                <?php endif; ?>
                <?php if (!empty($order['color'])): ?><span class="spec-pill"><?= htmlspecialchars($order['color']) ?></span><?php endif; ?>
              <?php endif; ?>
            </div>
            <div class="order-sub">
              Dispatch Date &amp; Time: <?= $dispTimeFmt ?>
              &nbsp;|&nbsp; Created: <?= date('d M Y', strtotime($order['created_at'])) ?>
            </div>
          </div>

          <div class="order-meta-right">
            <div class="order-packet-count"><?= number_format($order['actual_packet_count']) ?> / <?= number_format($order['target_qty']) ?></div>
            <div style="font-size:0.7rem; color:var(--gray-400); margin-top:1px;">packets</div>
            <span class="badge <?= $statusClass ?> mt-1" style="font-size:0.7rem;"><?= $statusLabel ?></span>
          </div>

          <span class="order-chevron">&#x25B6;</span>
        </div>

        <!-- Order Detail Panel (lazy loaded) -->
        <div class="order-detail-panel" id="opanel-<?= $uniqueId ?>">
          <div class="detail-loading" id="oloading-<?= $uniqueId ?>">&#x23F3; Loading product breakdown…</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
  <?php endforeach; ?>

  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
(function() {
  'use strict';

  function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = String(str || '');
    return d.innerHTML;
  }

  // ── Party toggle ────────────────────────────────────────────────
  window.toggleParty = function(idx) {
    var hdr   = document.getElementById('party-hdr-' + idx);
    var panel = document.getElementById('party-panel-' + idx);
    if (!hdr || !panel) return;
    var isOpen = panel.classList.contains('show');
    hdr.classList.toggle('open', !isOpen);
    panel.classList.toggle('show', !isOpen);
  };

  // ── Order toggle (lazy loads product breakdown via AJAX) ─────────
  var loadedOrders = {};

  window.toggleOrder = function(uniqueId, orderId) {
    var hdr    = document.getElementById('ohdr-'    + uniqueId);
    var panel  = document.getElementById('opanel-'  + uniqueId);
    var loader = document.getElementById('oloading-'+ uniqueId);
    if (!hdr || !panel) return;

    var isOpen = panel.classList.contains('show');
    hdr.classList.toggle('open', !isOpen);
    panel.classList.toggle('show', !isOpen);

    if (!isOpen && !loadedOrders[uniqueId]) {
      // Load via AJAX
      fetch('api/history_order_detail.php?order_id=' + orderId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
          loadedOrders[uniqueId] = true;
          renderOrderDetail(panel, loader, data);
        })
        .catch(function(err) {
          if (loader) loader.innerHTML = '<span style="color:var(--danger);">&#x274C; Failed to load.</span>';
          console.error(err);
        });
    }
  };

  function renderOrderDetail(panel, loader, data) {
    if (!data.success) {
      if (loader) loader.innerHTML = '<span style="color:var(--danger);">&#x274C; ' + escHtml(data.message) + '</span>';
      return;
    }
    if (!data.groups || data.groups.length === 0) {
      if (loader) loader.innerHTML = '<span style="color:var(--gray-400); font-size:0.82rem;">No packets found for this order yet.</span>';
      return;
    }

    var html = '<div style="margin-bottom:0.4rem; font-size:0.75rem; color:var(--gray-500); font-weight:600;">'
             + data.groups.length + ' product group(s) — '
             + data.total + ' total packets — click a group to see individual packet numbers'
             + '</div>';

    data.groups.forEach(function(grp, gi) {
      var sizeFmt = (grp.size && grp.size !== 'N/A' && grp.size !== '-')
        ? grp.size + (grp.size.indexOf('ft') === -1 ? ' ft' : '') : '';
      var pgId = panel.id + '-pg-' + gi;

      html += '<div class="prod-group">';
      html += '<div class="prod-group-header" id="' + pgId + '-hdr" onclick="toggleProdGroup(\'' + pgId + '\')">'
           + '<span class="badge" style="background:#eef2ff;color:var(--primary);font-size:0.75rem;">' + escHtml(grp.category) + '</span>'
           + '<span class="badge" style="background:#ecfdf5;color:#047857;font-size:0.75rem;">'    + escHtml(grp.brand)    + '</span>'
           + '<span class="spec-pill">' + escHtml(grp.gsm)   + ' GSM</span>'
           + (sizeFmt ? '<span class="spec-pill">' + escHtml(sizeFmt) + '</span>' : '')
           + '<span class="spec-pill">' + escHtml(grp.color) + '</span>'
           + '<span class="badge bg-primary ms-1" style="font-size:0.75rem;">Qty: ' + grp.qty + '</span>'
           + '<span class="prod-group-chevron">&#x25B6;</span>'
           + '</div>';

      html += '<div class="prod-packets-list" id="' + pgId + '-list">';
      if (grp.packets && grp.packets.length > 0) {
        grp.packets.forEach(function(pkt) {
          html += '<div class="prod-packet-row">'
               + '<span class="prod-packet-qr">' + escHtml(pkt.qr_id) + '</span>'
               + '<span style="color:var(--gray-400);white-space:nowrap;">' + escHtml(pkt.dispatched_fmt) + '</span>'
               + '<span class="badge bg-success" style="font-size:0.68rem;">' + escHtml(pkt.status) + '</span>'
               + '</div>';
        });
      } else {
        html += '<div style="padding:0.5rem 0.85rem; font-size:0.78rem; color:var(--gray-400);">No packets in this group.</div>';
      }
      html += '</div>'; // end prod-packets-list
      html += '</div>'; // end prod-group
    });

    panel.innerHTML = html;
  }

  window.toggleProdGroup = function(pgId) {
    var hdr  = document.getElementById(pgId + '-hdr');
    var list = document.getElementById(pgId + '-list');
    if (!hdr || !list) return;
    var isOpen = list.classList.contains('show');
    hdr.classList.toggle('open', !isOpen);
    list.classList.toggle('show', !isOpen);
  };

})();
</script>
</body>
</html>
