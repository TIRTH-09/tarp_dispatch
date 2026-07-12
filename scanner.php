<?php
// scanner.php — Supervisor: Scan QR codes to fulfill a dispatch order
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
        die("Order not found.");
    }
} catch (PDOException $e) {
    die("Database error: " . htmlspecialchars($e->getMessage()));
}

$page_title = 'Scan to Fulfill';
$back_link  = 'dispatch_order.php';
$back_label = '← Orders';
require_once 'includes/header.php';
?>

<style>
  /* Scanner specific styles */
  .scanner-container {
    max-width: 600px;
    margin: 0 auto;
  }
  .order-summary {
    background: var(--gray-100);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-md);
    padding: 1.25rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  }
  .order-summary h2 {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 0.5rem;
  }
  .order-summary .spec-row {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-top: 0.75rem;
  }
  
  #reader {
    width: 100%;
    border-radius: var(--radius-md);
    overflow: hidden;
    box-shadow: var(--card-shadow);
    border: none !important; /* Override library border */
    background: var(--gray-50);
  }
  /* Library injects some inline styles, we need to override nicely if possible */
  #reader video {
    object-fit: cover;
  }

  .manual-input-box {
    display: flex;
    gap: 0.5rem;
    margin-top: 1.5rem;
  }
  
  .progress-bar-wrap {
    background: var(--gray-200);
    border-radius: 8px;
    height: 12px;
    width: 100%;
    overflow: hidden;
    margin-top: 0.5rem;
  }
  .progress-fill {
    background: var(--success);
    height: 100%;
    transition: width 0.3s ease;
  }
  
  .status-message {
    padding: 1rem;
    border-radius: var(--radius-md);
    margin-top: 1.5rem;
    font-weight: 600;
    text-align: center;
    display: none;
  }
  .status-success {
    background: var(--success-faint);
    color: #14532d;
    border: 1px solid #86efac;
    display: block;
  }
  .status-error {
    background: var(--danger-faint);
    color: #7f1d1d;
    border: 1px solid #fca5a5;
    display: block;
  }
</style>

<div class="container py-4 scanner-container">
  
  <div class="order-summary">
    <h2>Order #<?= $order['id'] ?> - <?= htmlspecialchars($order['customer_name']) ?></h2>
    <div class="spec-row">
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
    
    <div class="mt-3 d-flex justify-content-between align-items-end">
      <div>
        <span style="font-size: 0.8rem; color: var(--gray-500); text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em;">Fulfillment Progress</span>
      </div>
      <div style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">
        <span id="qty-scanned"><?= $order['scanned_qty'] ?></span> / <span id="qty-target"><?= $order['target_qty'] ?></span>
      </div>
    </div>
    
    <div class="progress-bar-wrap">
      <?php 
        $pct = min(100, round(($order['scanned_qty'] / $order['target_qty']) * 100)); 
      ?>
      <div class="progress-fill" id="progress-fill" style="width: <?= $pct ?>%;"></div>
    </div>
  </div>

  <?php if ($order['status'] === 'completed'): ?>
    <div class="status-message status-success">
      &#x2705; This order has been completely fulfilled!
    </div>
    <div class="mt-4 text-center">
      <a href="dispatch_order.php" class="btn-primary-custom" style="display:inline-block; text-decoration:none;">Back to Orders</a>
    </div>
  <?php else: ?>

    <div id="scanner-wrapper">
      <div id="reader"></div>
      
      <div class="manual-input-box">
        <input type="text" id="manual_qr" class="input-custom flex-grow-1" placeholder="Or type QR ID manually (e.g. PKT-1234-...)">
        <button type="button" class="btn-primary-custom m-0" id="btn-manual-submit" style="white-space: nowrap;">Verify</button>
      </div>
    </div>

    <div id="scan-feedback" class="status-message"></div>
    
    <!-- Audio feedback files -->
    <!-- (Using empty data URIs to avoid 404s, but in reality you'd link to actual .mp3 files) -->
    <audio id="audio-success" src="data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA"></audio>
    <audio id="audio-error" src="data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA"></audio>

  <?php endif; ?>

</div>

<!-- html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript" defer></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Only init scanner if not completed
    if (!document.getElementById('reader')) return;

    const orderId = <?= $order_id ?>;
    let isProcessing = false;
    let html5QrcodeScanner = null;

    const qtyScannedEl = document.getElementById('qty-scanned');
    const qtyTargetEl  = document.getElementById('qty-target');
    const progressFill = document.getElementById('progress-fill');
    const feedbackEl   = document.getElementById('scan-feedback');
    const manualInput  = document.getElementById('manual_qr');
    const manualBtn    = document.getElementById('btn-manual-submit');
    const scannerWrap  = document.getElementById('scanner-wrapper');

    const audioSuccess = document.getElementById('audio-success');
    const audioError   = document.getElementById('audio-error');

    function playSound(type) {
        try {
            if(type === 'success' && audioSuccess) {
                audioSuccess.currentTime = 0; audioSuccess.play();
            } else if(type === 'error' && audioError) {
                audioError.currentTime = 0; audioError.play();
            }
        } catch(e) {}
    }

    function showFeedback(isSuccess, msg) {
        feedbackEl.className = 'status-message ' + (isSuccess ? 'status-success' : 'status-error');
        feedbackEl.innerHTML = (isSuccess ? '&#x2705; ' : '&#x274C; ') + msg;
        
        // Auto hide success after 3s, keep errors visible until next scan
        if (isSuccess) {
            setTimeout(() => {
                feedbackEl.className = 'status-message';
            }, 3000);
        }
    }

    function processQRCode(qrText) {
        if (isProcessing) return;
        isProcessing = true;
        
        // Reset feedback
        feedbackEl.className = 'status-message';

        const formData = new FormData();
        formData.append('qr_id', qrText);
        formData.append('order_id', orderId);

        fetch('api/verify_scan.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                playSound('success');
                showFeedback(true, data.message);
                manualInput.value = ''; // clear input

                // Update UI
                qtyScannedEl.textContent = data.scanned_qty;
                const target = parseInt(qtyTargetEl.textContent);
                const pct = Math.min(100, Math.round((data.scanned_qty / target) * 100));
                progressFill.style.width = pct + '%';

                if (data.order_completed) {
                    showFeedback(true, "Order completely fulfilled!");
                    if(html5QrcodeScanner) html5QrcodeScanner.clear();
                    scannerWrap.style.display = 'none';
                }
            } else {
                playSound('error');
                showFeedback(false, data.message);
            }
        })
        .catch(err => {
            console.error(err);
            playSound('error');
            showFeedback(false, "Network error occurred.");
        })
        .finally(() => {
            // slight delay before allowing next scan to prevent double scans
            setTimeout(() => { isProcessing = false; }, 1500); 
        });
    }

    function onScanSuccess(decodedText, decodedResult) {
        processQRCode(decodedText);
    }

    // Initialize scanner only after the script has loaded
    // Defer attribute means it loads asynchronously
    let initAttempts = 0;
    function tryInitScanner() {
        if (typeof Html5QrcodeScanner !== 'undefined') {
            html5QrcodeScanner = new Html5QrcodeScanner(
                "reader",
                { fps: 10, qrbox: {width: 250, height: 250} },
                /* verbose= */ false
            );
            html5QrcodeScanner.render(onScanSuccess);
        } else {
            initAttempts++;
            if(initAttempts < 20) {
                setTimeout(tryInitScanner, 100);
            }
        }
    }
    tryInitScanner();

    // Manual fallback
    manualBtn.addEventListener('click', function() {
        const val = manualInput.value.trim();
        if (val) {
            processQRCode(val);
        }
    });

    manualInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            manualBtn.click();
        }
    });
});
</script>

</body>
</html>
