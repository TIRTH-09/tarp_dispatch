<?php
// warehouse_receiving.php — Continuous Warehouse Receiving Screen
$page_title = 'Warehouse Receiving';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'config/db.php';
require_once 'includes/header.php';

// Fetch current warehouse stock
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM packets WHERE status = 'warehouse'");
    $wh_stock = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    $wh_stock = 0;
}
?>

<!-- Include html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<style>
  .receiving-wrap {
    max-width: 1000px;
    margin: 0 auto;
    padding: 2rem 1rem;
  }
  .wh-header-box {
    background: #fff;
    border-radius: var(--radius-md);
    padding: 1.5rem;
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
  }
  .wh-stock-counter {
    background: #ecfdf5;
    border: 2px solid var(--success);
    color: #047857;
    border-radius: var(--radius-md);
    padding: 0.75rem 1.5rem;
    text-align: center;
  }
  .wh-stock-number {
    font-size: 1.8rem;
    font-weight: 800;
    line-height: 1;
  }
  .wh-stock-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  
  .scanner-box {
    background: #fff;
    border-radius: var(--radius-md);
    padding: 1.5rem;
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    margin-bottom: 1.5rem;
  }
  #reader {
    width: 100%;
    max-width: 500px;
    margin: 0 auto;
    border-radius: var(--radius-md);
    overflow: hidden;
    border: 2px solid var(--gray-300);
  }
  .status-banner {
    padding: 1rem 1.25rem;
    border-radius: var(--radius-md);
    font-weight: 700;
    text-align: center;
    margin-top: 1rem;
    display: none;
    font-size: 1.05rem;
  }
  .status-banner.success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #34d399;
  }
  .status-banner.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #f87171;
  }
  
  .received-table-box {
    background: #fff;
    border-radius: var(--radius-md);
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    overflow: hidden;
  }
  .received-table-header {
    background: var(--gray-100);
    padding: 1rem 1.25rem;
    font-weight: 700;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
</style>

<div class="receiving-wrap">

  <div class="wh-header-box">
    <div>
      <h1 style="font-size: 1.5rem; font-weight: 800; margin: 0; color: var(--gray-900);">&#x1F3E2; Warehouse Receiving</h1>
      <p style="color: var(--gray-600); margin: 0.25rem 0 0; font-size: 0.9rem;">
        Continuously scan Production stickers (`status = 'printed'`) to accept them into Warehouse inventory.
      </p>
    </div>
    <div class="wh-stock-counter">
      <div class="wh-stock-label">Live Warehouse Stock</div>
      <div class="wh-stock-number" id="live-wh-stock"><?= number_format($wh_stock) ?></div>
    </div>
  </div>

  <!-- Scanner Controls & Operator Input -->
  <div class="scanner-box">
    <div class="row g-3 align-items-center mb-4">
      <div class="col-md-5">
        <label for="wh-operator" class="form-label" style="font-size: 0.85rem; font-weight: 700; color: var(--gray-700);">
          Operator / Receiver Name (Optional)
        </label>
        <input type="text" id="wh-operator" class="form-control" placeholder="e.g. Rahul / Shift A">
      </div>
      <div class="col-md-7">
        <label for="manual-qr-input" class="form-label" style="font-size: 0.85rem; font-weight: 700; color: var(--gray-700);">
          Manual Barcode Entry / Gun Input
        </label>
        <form id="manual-form" class="d-flex gap-2">
          <input type="text" id="manual-qr-input" class="form-control font-monospace" placeholder="Scan or type PKT-..." autocomplete="off">
          <button type="submit" class="btn btn-primary px-4 fw-bold">Receive</button>
        </form>
      </div>
    </div>

    <!-- Live Camera Scanner Feed -->
    <div id="reader"></div>

    <!-- Status Alert Banner -->
    <div id="scan-banner" class="status-banner"></div>
  </div>

  <!-- Session Scanned Packets Table -->
  <div class="received-table-box">
    <div class="received-table-header">
      <span>&#x1F4CB; Recently Scanned Into Warehouse (This Session)</span>
      <span class="badge bg-secondary" id="session-count">0 Packets</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="ps-4">Packet Number</th>
            <th>Category &amp; Brand</th>
            <th>GSM &amp; Size</th>
            <th>Color</th>
            <th class="text-end pe-4">Received Time</th>
          </tr>
        </thead>
        <tbody id="session-table-body">
          <tr id="no-scans-row">
            <td colspan="5" class="text-center py-4 text-muted font-monospace">
              No packets scanned yet in this session.<br>
              <small>(Keep camera live or use barcode scanner above)</small>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Audio Feedback -->
<script>
var audioCtx = null;
function playBeep(success) {
  try {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    var osc = audioCtx.createOscillator();
    var gain = audioCtx.createGain();
    osc.connect(gain);
    gain.connect(audioCtx.destination);
    if (success) {
      osc.frequency.value = 880; // High frequency beep
      gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
      osc.start();
      osc.stop(audioCtx.currentTime + 0.15);
    } else {
      osc.frequency.value = 220; // Low frequency buzzer
      gain.gain.setValueAtTime(0.25, audioCtx.currentTime);
      osc.start();
      osc.stop(audioCtx.currentTime + 0.35);
    }
  } catch(e) { console.warn('Audio Context error:', e); }
}
</script>

<!-- Continuous Scanner & AJAX Logic -->
<script>
(function() {
  var lastScanCode = '';
  var lastScanTime = 0;
  var isProcessing = false;
  var sessionCount = 0;

  var bannerEl      = document.getElementById('scan-banner');
  var whStockEl     = document.getElementById('live-wh-stock');
  var sessionCountEl= document.getElementById('session-count');
  var tableBody     = document.getElementById('session-table-body');
  var noScansRow    = document.getElementById('no-scans-row');
  var manualInput   = document.getElementById('manual-qr-input');
  var operatorInput = document.getElementById('wh-operator');

  function showBanner(text, isSuccess) {
    bannerEl.style.display = 'block';
    bannerEl.className = 'status-banner ' + (isSuccess ? 'success' : 'error');
    bannerEl.innerHTML = text;
  }

  function processReceive(qrId) {
    if (!qrId) return;
    var now = Date.now();
    // Debounce exact same scan within 1.5 seconds to prevent double-scan
    if (qrId === lastScanCode && (now - lastScanTime) < 1500) {
      return;
    }
    if (isProcessing) return;

    lastScanCode = qrId;
    lastScanTime = now;
    isProcessing = true;

    showBanner('⏳ Verifying packet <strong>' + escHtml(qrId) + '</strong>...', true);

    var formData = new FormData();
    formData.append('qr_id', qrId);
    if (operatorInput && operatorInput.value.trim() !== '') {
      formData.append('operator', operatorInput.value.trim());
    }

    fetch('api/verify_warehouse_receive.php', {
      method: 'POST',
      body: formData
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
      isProcessing = false;
      if (data.success) {
        playBeep(true);
        showBanner('&#x2705; ' + data.message, true);
        
        if (data.wh_total !== undefined && whStockEl) {
          whStockEl.textContent = data.wh_total.toLocaleString();
        }

        // Add to live session table
        if (noScansRow) noScansRow.remove();
        sessionCount++;
        if (sessionCountEl) sessionCountEl.textContent = sessionCount + ' Packets';

        var tr = document.createElement('tr');
        tr.style.backgroundColor = '#ecfdf5';
        tr.innerHTML = 
          '<td class="ps-4 font-monospace fw-bold text-primary">' + escHtml(data.packet.qr_id) + '</td>' +
          '<td><span class="badge" style="background:#eef2ff;color:var(--primary);">' + escHtml(data.packet.category) + '</span> ' +
              '<span class="badge" style="background:#ecfdf5;color:#047857;">' + escHtml(data.packet.brand) + '</span></td>' +
          '<td class="fw-bold">' + data.packet.gsm + ' GSM | ' + escHtml(data.packet.size) + ' ft</td>' +
          '<td><span class="badge border bg-light text-dark">' + escHtml(data.packet.color) + '</span></td>' +
          '<td class="text-end pe-4 font-monospace text-muted">' + escHtml(data.packet.received_time) + '</td>';
        
        tableBody.insertBefore(tr, tableBody.firstChild);
        setTimeout(function() { tr.style.backgroundColor = ''; tr.style.transition = 'background-color 1s ease'; }, 1200);

      } else {
        playBeep(false);
        showBanner('&#x274C; ' + (data.message || 'Verification failed.'), false);
      }
    })
    .catch(function(err) {
      isProcessing = false;
      playBeep(false);
      showBanner('&#x274C; Network error while verifying packet.', false);
      console.error(err);
    });
  }

  function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = str || '';
    return d.innerHTML;
  }

  // Manual input form submission
  document.getElementById('manual-form').addEventListener('submit', function(e) {
    e.preventDefault();
    var val = manualInput.value.trim();
    if (!val) return;
    processReceive(val);
    manualInput.value = '';
    manualInput.focus();
  });

  // Initialize Continuous Camera Scanner (Html5QrcodeScanner running without stop)
  function startContinuousScanner() {
    var html5QrcodeScanner = new Html5QrcodeScanner(
      "reader",
      { 
        fps: 15, 
        qrbox: { width: 260, height: 260 },
        rememberLastUsedCamera: true,
        aspectRatio: 1.0
      },
      /* verbose= */ false
    );

    html5QrcodeScanner.render(
      function onScanSuccess(decodedText) {
        processReceive(decodedText.trim());
      },
      function onScanFailure(error) {
        // Continuous scan running; silently ignore intermediate frames
      }
    );
  }

  window.addEventListener('DOMContentLoaded', startContinuousScanner);

})();
</script>

</body>
</html>
