<?php
$page_title = 'Dashboard';
// No back link on the dashboard
require_once 'includes/header.php';
?>

<style>
  /* Dashboard-specific: indigo body background */
  body { background-color: var(--primary); }
  .dashboard-wrap {
    min-height: calc(100vh - 57px);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem 3rem;
  }
  .dashboard-heading {
    color: rgba(255,255,255,0.9);
    font-size: 0.8rem;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    text-align: center;
    margin-bottom: 1.75rem;
    opacity: 0.75;
  }
</style>

<div class="dashboard-wrap">
  <p class="dashboard-heading">Select a module to get started</p>

  <div class="container" style="max-width: 800px;">
    <div class="row g-3 justify-content-center">

      <!-- QR Generate -->
      <div class="col-6 col-md-4">
        <a href="generate.php" class="dashboard-card">
          <span class="card-icon">⬛</span>
          <div class="card-title">QR Generate</div>
          <div class="card-subtitle">Create packet labels</div>
        </a>
      </div>

      <!-- QR Lookup -->
      <div class="col-6 col-md-4">
        <a href="qr_info.php" class="dashboard-card">
          <span class="card-icon">🔍</span>
          <div class="card-title">QR Lookup</div>
          <div class="card-subtitle">Inspect packet info</div>
        </a>
      </div>

      <!-- Dispatch Order -->
      <div class="col-6 col-md-4">
        <a href="dispatch_order.php" class="dashboard-card">
          <span class="card-icon">📋</span>
          <div class="card-title">Dispatch Order</div>
          <div class="card-subtitle">Create customer orders</div>
        </a>
      </div>

      <!-- Dispatch History -->
      <div class="col-6 col-md-4">
        <a href="history.php" class="dashboard-card">
          <span class="card-icon">🗂</span>
          <div class="card-title">History</div>
          <div class="card-subtitle">View past dispatches</div>
        </a>
      </div>

      <!-- Reports -->
      <div class="col-6 col-md-4">
        <a href="reports.php" class="dashboard-card">
          <span class="card-icon">📊</span>
          <div class="card-title">Reports</div>
          <div class="card-subtitle">Analytics &amp; summaries</div>
        </a>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>
</body>
</html>