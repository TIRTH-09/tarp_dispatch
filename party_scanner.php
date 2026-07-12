<?php
// party_scanner.php — Continuous Party-wise Smart Dispatch Scanner Screen
require_once 'config/db.php';

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    die("Invalid Order ID.");
}

try {
    $stmt = $pdo->prepare("SELECT * FROM dispatch_orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        die("Party Dispatch Order not found.");
    }

    $stmtItems = $pdo->prepare("SELECT * FROM dispatch_items WHERE order_id = ? ORDER BY id ASC");
    $stmtItems->execute([$order_id]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    // If no dispatch_items found (old flat order fallback), synthesize one item from header
    if (empty($items) && $order['target_qty'] > 0 && $order['gsm'] > 0) {
        $items = [[
            'id'           => 0,
            'order_id'     => $order['id'],
            'category'     => $order['category'] ?: 'Tarpaulin',
            'brand'        => $order['brand']    ?: 'Esslene',
            'gsm'          => $order['gsm'],
            'size'         => $order['size'],
            'color'        => $order['color'],
            'required_qty' => $order['target_qty'],
            'scanned_qty'  => $order['scanned_qty']
        ]];
    }
} catch (PDOException $e) {
    die("Database error: " . htmlspecialchars($e->getMessage()));
}

$page_title = 'Party Continuous Scanner';
$back_link  = 'dispatch_order.php';
$back_label = '← Orders';
require_once 'includes/header.php';
?>

<style>
  /* Smart Party Scanner styles */
  .party-scanner-wrap {
    max-width: 1100px;
    margin: 0 auto;
  }
  .party-header-card {
    background: var(--gray-100);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-md);
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
  }
  .party-header-title h1 {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--primary-dark);
    margin: 0;
  }
  .party-header-title p {
    margin: 0.25rem 0 0 0;
    color: var(--gray-600);
    font-size: 0.95rem;
  }
  
  .scanner-box {
    background: var(--gray-50);
    border-radius: var(--radius-md);
    padding: 1rem;
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
  }
  #reader {
    width: 100%;
    border-radius: var(--radius-md);
    overflow: hidden;
    border: none !important;
    background: #000;
  }
  #reader video {
    object-fit: cover;
  }
  
  .manual-input-box {
    display: flex;
    gap: 0.5rem;
    margin-top: 1rem;
  }
  
  .status-banner {
    padding: 1rem 1.25rem;
    border-radius: var(--radius-md);
    margin-top: 1.25rem;
    font-weight: 700;
    font-size: 1.05rem;
    text-align: center;
    display: none;
    transition: all 0.2s ease;
  }
  .status-banner.success {
    background: #ecfdf5;
    color: #065f46;
    border: 2px solid #34d399;
    display: block;
  }
  .status-banner.error {
    background: #fef2f2;
    color: #991b1b;
    border: 2px solid #f87171;
    display: block;
  }
  .status-banner.completed {
    background: #eff6ff;
    color: #1e40af;
    border: 2px solid #60a5fa;
    display: block;
  }

  .items-progress-card {
    background: #fff;
    border-radius: var(--radius-md);
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    overflow: hidden;
  }
  .items-progress-header {
    background: var(--primary);
    color: #fff;
    padding: 1rem 1.25rem;
    font-weight: 700;
    font-size: 1.1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  
  .item-row {
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    transition: background 0.3s ease;
  }
  .item-row:last-child {
    border-bottom: none;
  }
  .item-row.is-completed {
    background: #f0fdf4;
  }
  .item-row.recently-updated {
    animation: highlightPulse 1.5s ease;
  }
  @keyframes highlightPulse {
    0% { background: #fef08a; }
    100% { background: transparent; }
  }
  
  .item-spec-info {
    flex: 1;
    min-width: 220px;
  }
  .item-spec-title {
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--gray-900);
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
  }
  .item-spec-badges {
    margin-top: 0.35rem;
    display: flex;
    gap: 0.4rem;
    flex-wrap: wrap;
  }
  
  .item-qty-info {
    min-width: 180px;
    text-align: right;
  }
  .qty-display {
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--primary);
  }
  .qty-display.done {
    color: var(--success);
  }
  .progress-bar-wrap {
    background: var(--gray-200);
    border-radius: 8px;
    height: 10px;
    width: 180px;
    overflow: hidden;
    margin-top: 0.4rem;
    display: inline-block;
  }
  .progress-fill {
    background: var(--primary);
    height: 100%;
    transition: width 0.4s ease;
  }
  .progress-fill.done {
    background: var(--success);
  }
</style>

<div class="container py-4 party-scanner-wrap">
  
  <!-- Party Order Header -->
  <div class="party-header-card">
    <div class="party-header-title">
      <h1>Party Order #<?= $order['id'] ?> — <?= htmlspecialchars($order['customer_name']) ?></h1>
      <p>Continuous Smart Dispatch &middot; Created: <?= date('d M Y, H:i', strtotime($order['created_at'])) ?></p>
    </div>
    <div>
      <span id="order-status-badge" class="badge <?= $order['status'] === 'completed' ? 'bg-success' : 'bg-primary' ?>" style="font-size:1rem; padding: 0.6rem 1rem;">
        <?= $order['status'] === 'completed' ? '🎉 COMPLETED' : '⚡ IN PROGRESS' ?>
      </span>
    </div>
  </div>

  <div class="row g-4 align-items-start">
    
    <!-- LEFT COLUMN: Continuous Scanner -->
    <div class="col-lg-5">
      <div class="scanner-box">
        <div style="font-weight: 700; color: var(--gray-800); margin-bottom: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
          <span>&#x1F4F7; Live Continuous Scanner</span>
          <span class="badge bg-success" style="font-size:0.75rem;">Continuous Mode On</span>
        </div>
        
        <div id="reader"></div>
        
        <div class="manual-input-box">
          <input type="text" id="manual_qr" class="input-custom flex-grow-1" placeholder="Type QR ID (e.g. PKT-...)" autocomplete="off">
          <button type="button" class="btn-primary-custom m-0" id="btn-manual-submit" style="white-space: nowrap;">Scan</button>
        </div>
      </div>

      <div id="status-banner" class="status-banner <?= $order['status'] === 'completed' ? 'completed' : '' ?>">
        <?= $order['status'] === 'completed' ? '🎉 This party dispatch order has been completely fulfilled!' : '' ?>
      </div>
    </div>

    <!-- RIGHT COLUMN: Live Line Items Progress Grid -->
    <div class="col-lg-7">
      <div class="items-progress-card">
        <div class="items-progress-header">
          <span>&#x1F4CB; Dispatch Line Items Progress</span>
          <span id="header-items-count"><?= count($items) ?> Item(s)</span>
        </div>
        
        <div id="items-list-container">
          <?php foreach ($items as $item): 
            $req = (int)$item['required_qty'];
            $scan = (int)$item['scanned_qty'];
            $pct = $req > 0 ? min(100, round(($scan / $req) * 100)) : 100;
            $isDone = ($scan >= $req);
          ?>
          <div class="item-row <?= $isDone ? 'is-completed' : '' ?>" id="item-row-<?= $item['id'] ?>">
            <div class="item-spec-info">
              <div class="item-spec-title">
                <span><?= (int)$item['gsm'] ?> GSM &middot; <?= htmlspecialchars($item['size']) ?> <?= strpos($item['size'], 'ft') === false && $item['size'] !== 'N/A' && $item['size'] !== '-' ? 'ft' : '' ?></span>
                <?php if ($isDone): ?>
                <span class="badge bg-success ms-1">&#x2714; Fulfilled</span>
                <?php endif; ?>
              </div>
              <div class="item-spec-badges">
                <?php if (!empty($item['category'])): ?>
                <span class="spec-pill" style="background:#eef2ff;color:var(--primary);font-weight:700;"><?= htmlspecialchars($item['category']) ?></span>
                <?php endif; ?>
                <?php if (!empty($item['brand'])): ?>
                <span class="spec-pill" style="background:#ecfdf5;color:#047857;font-weight:700;"><?= htmlspecialchars($item['brand']) ?></span>
                <?php endif; ?>
                <span class="spec-pill" style="background:var(--gray-200);color:var(--gray-800);"><?= htmlspecialchars($item['color']) ?></span>
              </div>
            </div>
            <div class="item-qty-info">
              <div class="qty-display <?= $isDone ? 'done' : '' ?>" id="qty-text-<?= $item['id'] ?>">
                <?= $scan ?> / <?= $req ?> <?= $isDone ? '✔' : '' ?>
              </div>
              <div class="progress-bar-wrap">
                <div class="progress-fill <?= $isDone ? 'done' : '' ?>" id="progress-bar-<?= $item['id'] ?>" style="width: <?= $pct ?>%;"></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Audio feedback files using data URIs -->
<audio id="audio-success" src="data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA"></audio>
<audio id="audio-error" src="data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA"></audio>

<script src="https://unpkg.com/html5-qrcode" type="text/javascript" defer></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const orderId = <?= $order_id ?>;
    let isProcessing = false;
    let lastScannedQr = '';
    let lastScannedTime = 0;
    let html5QrcodeScanner = null;

    const bannerEl = document.getElementById('status-banner');
    const manualInput = document.getElementById('manual_qr');
    const manualBtn = document.getElementById('btn-manual-submit');
    const orderStatusBadge = document.getElementById('order-status-badge');
    
    const audioSuccess = document.getElementById('audio-success');
    const audioError = document.getElementById('audio-error');

    function playSound(type) {
        try {
            if (type === 'success' && audioSuccess) {
                audioSuccess.currentTime = 0; audioSuccess.play();
            } else if (type === 'error' && audioError) {
                audioError.currentTime = 0; audioError.play();
            }
        } catch(e) {}
    }

    function showBanner(type, message) {
        bannerEl.className = 'status-banner ' + type;
        bannerEl.innerHTML = (type === 'success' ? '&#x2705; ' : (type === 'completed' ? '🎉 ' : '&#x274C; ')) + message;
    }

    // Update the live DOM progress grid without reloading the page
    function updateItemsGrid(items, matchedItemId) {
        if (!Array.isArray(items)) return;
        
        items.forEach(item => {
            const rowEl = document.getElementById('item-row-' + item.id);
            const qtyTextEl = document.getElementById('qty-text-' + item.id);
            const progressBarEl = document.getElementById('progress-bar-' + item.id);
            
            if (!rowEl || !qtyTextEl || !progressBarEl) return;
            
            const req = parseInt(item.required_qty) || 0;
            const scan = parseInt(item.scanned_qty) || 0;
            const pct = req > 0 ? Math.min(100, Math.round((scan / req) * 100)) : 100;
            const isDone = (scan >= req);
            
            qtyTextEl.innerHTML = `${scan} / ${req} ${isDone ? '✔' : ''}`;
            qtyTextEl.className = `qty-display ${isDone ? 'done' : ''}`;
            
            progressBarEl.style.width = pct + '%';
            progressBarEl.className = `progress-fill ${isDone ? 'done' : ''}`;
            
            if (isDone) {
                rowEl.classList.add('is-completed');
                // check if fulfilled badge exists, if not add it
                const titleEl = rowEl.querySelector('.item-spec-title');
                if (titleEl && !titleEl.querySelector('.badge.bg-success')) {
                    const badge = document.createElement('span');
                    badge.className = 'badge bg-success ms-1';
                    badge.innerHTML = '✔ Fulfilled';
                    titleEl.appendChild(badge);
                }
            } else {
                rowEl.classList.remove('is-completed');
            }
            
            // Pulse highlight the row that was just incremented
            if (item.id == matchedItemId) {
                rowEl.classList.remove('recently-updated');
                void rowEl.offsetWidth; // trigger reflow
                rowEl.classList.add('recently-updated');
            }
        });
    }

    function processQRCode(qrText) {
        qrText = qrText.trim();
        if (!qrText) return;

        // Requirement 5 & 10: Continuous scanning without stopping.
        // Prevent double-sending identical QR within 1.5 seconds if camera scans duplicate frame,
        // but immediately allow next packet!
        const now = Date.now();
        if (isProcessing) return;
        if (qrText === lastScannedQr && (now - lastScannedTime) < 1500) {
            return;
        }

        isProcessing = true;
        lastScannedQr = qrText;
        lastScannedTime = now;

        const formData = new FormData();
        formData.append('qr_id', qrText);
        formData.append('order_id', orderId);

        fetch('api/verify_party_scan.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                playSound('success');
                manualInput.value = ''; // clear manual input
                
                // Update live items progress table
                if (data.items) {
                    updateItemsGrid(data.items, data.matched_item_id);
                }
                
                if (data.order_completed) {
                    showBanner('completed', data.message);
                    orderStatusBadge.className = 'badge bg-success';
                    orderStatusBadge.innerHTML = '🎉 COMPLETED';
                } else {
                    showBanner('success', data.message);
                }
            } else {
                playSound('error');
                showBanner('error', data.message);
            }
        })
        .catch(err => {
            console.error(err);
            playSound('error');
            showBanner('error', 'Network error occurred during scan verification.');
        })
        .finally(() => {
            // Immediately release lock so continuous camera feed can scan the next packet!
            isProcessing = false;
        });
    }

    function onScanSuccess(decodedText) {
        processQRCode(decodedText);
    }

    // Initialize Html5QrcodeScanner asynchronously
    let initAttempts = 0;
    function tryInitScanner() {
        if (typeof Html5QrcodeScanner !== 'undefined') {
            html5QrcodeScanner = new Html5QrcodeScanner(
                "reader",
                { 
                    fps: 15, // High FPS for rapid continuous scanning
                    qrbox: { width: 250, height: 250 } 
                },
                /* verbose= */ false
            );
            html5QrcodeScanner.render(onScanSuccess);
        } else {
            initAttempts++;
            if (initAttempts < 30) {
                setTimeout(tryInitScanner, 100);
            }
        }
    }
    tryInitScanner();

    // Manual fallback handlers
    manualBtn.addEventListener('click', function() {
        processQRCode(manualInput.value);
    });

    manualInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            processQRCode(manualInput.value);
        }
    });
});
</script>

</body>
</html>
