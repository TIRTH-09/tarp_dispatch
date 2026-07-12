<?php
/**
 * warehouse_inventory.php
 * Full-featured Warehouse Inventory browser.
 * Features: Search, Filter, Sort, Dual view (Stock Summary / Packet Details), Pagination.
 */
require_once 'config/db.php';

// ── Read filter/sort/mode params ────────────────────────────────
$mode     = isset($_GET['mode'])     ? trim($_GET['mode'])     : 'summary';
$q        = isset($_GET['q'])        ? trim($_GET['q'])        : '';
$brand    = isset($_GET['brand'])    ? trim($_GET['brand'])    : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$gsm      = isset($_GET['gsm'])      ? trim($_GET['gsm'])      : '';
$size     = isset($_GET['size'])     ? trim($_GET['size'])     : '';
$color    = isset($_GET['color'])    ? trim($_GET['color'])    : '';
$sort     = isset($_GET['sort'])     ? trim($_GET['sort'])     : 'newest';
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 50;

if (!in_array($mode, ['summary', 'detail'], true)) $mode = 'summary';

// ── Fetch filter option lists for dropdowns ──────────────────────
try {
    $brands     = $pdo->query("SELECT DISTINCT COALESCE(brand,'Esslene')    AS v FROM packets WHERE status='warehouse' ORDER BY v")->fetchAll(PDO::FETCH_COLUMN);
    $categories = $pdo->query("SELECT DISTINCT COALESCE(category,'Tarpaulin') AS v FROM packets WHERE status='warehouse' ORDER BY v")->fetchAll(PDO::FETCH_COLUMN);
    $gsms       = $pdo->query("SELECT DISTINCT gsm FROM packets WHERE status='warehouse' ORDER BY gsm")->fetchAll(PDO::FETCH_COLUMN);

    // Total stock count
    $wh_total = (int)$pdo->query("SELECT COUNT(*) FROM packets WHERE status='warehouse'")->fetchColumn();

} catch (PDOException $e) {
    $brands = []; $categories = []; $gsms = [];
    $wh_total = 0;
    $db_error = $e->getMessage();
}

$page_title = 'Warehouse Inventory';
$back_link  = 'index.php';
$back_label = '← Dashboard';
require_once 'includes/header.php';

// Helper: build query string with overrides
function buildQS(array $overrides = []): string {
    $base = [
        'mode' => $_GET['mode'] ?? 'summary',
        'q'    => $_GET['q']    ?? '',
        'brand'=> $_GET['brand'] ?? '',
        'category' => $_GET['category'] ?? '',
        'gsm'  => $_GET['gsm']  ?? '',
        'size' => $_GET['size'] ?? '',
        'color'=> $_GET['color'] ?? '',
        'sort' => $_GET['sort'] ?? 'newest',
        'page' => $_GET['page'] ?? 1,
    ];
    $merged = array_merge($base, $overrides);
    $filtered = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($filtered);
}
?>

<style>
  /* ── Warehouse Inventory Page Styles ─────────────────── */
  .wh-container { max-width: 1200px; margin: 0 auto; padding: 0 1rem 3rem; }

  /* Filter bar */
  .wh-filter-bar {
    background: #fff;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-md);
    box-shadow: var(--card-shadow);
    padding: 1.1rem 1.25rem;
    margin-bottom: 1.25rem;
  }
  .wh-filter-bar-title {
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--gray-500);
    margin-bottom: 0.65rem;
  }
  .wh-filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 0.65rem;
    align-items: end;
  }
  .wh-filter-group label {
    display: block;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--gray-500);
    margin-bottom: 0.25rem;
  }
  .wh-filter-group select,
  .wh-filter-group input {
    width: 100%;
    border: 1.5px solid var(--gray-200);
    border-radius: var(--radius-sm);
    padding: 0.45rem 0.7rem;
    font-size: 0.85rem;
    font-family: var(--font-sans);
    color: var(--gray-900);
    background: #fff;
    outline: none;
    transition: border-color 0.15s;
  }
  .wh-filter-group select:focus,
  .wh-filter-group input:focus  { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(79,70,229,0.1); }

  .wh-filter-actions {
    display: flex;
    gap: 0.5rem;
    align-items: flex-end;
    flex-wrap: wrap;
    padding-top: 0.65rem;
    border-top: 1px dashed var(--gray-200);
    margin-top: 0.65rem;
  }

  /* View mode tabs */
  .wh-tabs {
    display: flex;
    gap: 0;
    background: var(--gray-100);
    border-radius: var(--radius-sm);
    padding: 3px;
    width: fit-content;
    border: 1px solid var(--gray-200);
  }
  .wh-tab {
    padding: 0.45rem 1.1rem;
    font-size: 0.82rem;
    font-weight: 700;
    border-radius: calc(var(--radius-sm) - 2px);
    text-decoration: none;
    color: var(--gray-600);
    transition: all 0.18s ease;
    white-space: nowrap;
  }
  .wh-tab.active {
    background: #fff;
    color: var(--primary);
    box-shadow: 0 1px 4px rgba(0,0,0,0.1);
  }
  .wh-tab:hover:not(.active) { color: var(--primary); }

  /* Sort bar */
  .wh-sort-bar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    font-size: 0.78rem;
    color: var(--gray-500);
  }
  .wh-sort-btn {
    padding: 0.28rem 0.65rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-decoration: none;
    color: var(--gray-600);
    border: 1px solid var(--gray-200);
    background: #fff;
    transition: all 0.15s;
    white-space: nowrap;
  }
  .wh-sort-btn:hover  { border-color: var(--primary); color: var(--primary); }
  .wh-sort-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }

  /* Inventory table */
  .wh-table-card {
    background: #fff;
    border-radius: var(--radius-md);
    border: 1px solid var(--gray-200);
    box-shadow: var(--card-shadow);
    overflow: hidden;
  }
  .wh-table-header {
    background: var(--gray-100);
    padding: 0.85rem 1.25rem;
    font-weight: 700;
    font-size: 0.85rem;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.5rem;
  }

  /* Expandable group row */
  .wh-group-row {
    border-bottom: 1px solid var(--gray-100);
  }
  .wh-group-row:last-child { border-bottom: none; }

  .wh-group-header {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.75rem 1.25rem;
    cursor: pointer;
    transition: background 0.15s ease;
    flex-wrap: wrap;
  }
  .wh-group-header:hover { background: var(--primary-faint); }

  .wh-expand-chevron {
    font-size: 0.75rem;
    color: var(--gray-400);
    transition: transform 0.22s ease;
    flex-shrink: 0;
    margin-left: auto;
  }
  .wh-group-header.open .wh-expand-chevron { transform: rotate(90deg); }

  .wh-group-packets {
    display: none;
    background: var(--gray-50);
    border-top: 1px solid var(--gray-100);
    padding: 0.5rem 0;
  }
  .wh-group-packets.show { display: block; }
  .wh-group-pkt-loading {
    padding: 0.65rem 1.5rem;
    font-size: 0.8rem;
    color: var(--gray-400);
  }

  .wh-pkt-row {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.38rem 1.5rem;
    font-size: 0.8rem;
    border-bottom: 1px solid var(--gray-100);
  }
  .wh-pkt-row:last-child { border-bottom: none; }
  .wh-pkt-qr {
    font-family: var(--font-mono);
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--primary);
    flex: 1;
    min-width: 0;
    word-break: break-all;
  }

  /* Pagination */
  .wh-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    padding: 1rem;
    border-top: 1px solid var(--gray-100);
    flex-wrap: wrap;
  }
  .wh-page-btn {
    padding: 0.35rem 0.75rem;
    border-radius: var(--radius-sm);
    text-decoration: none;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--gray-700);
    border: 1px solid var(--gray-200);
    background: #fff;
    transition: all 0.15s;
  }
  .wh-page-btn:hover  { border-color: var(--primary); color: var(--primary); }
  .wh-page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
  .wh-page-btn.disabled { opacity: 0.35; pointer-events: none; }

  /* Empty state */
  .wh-empty {
    text-align: center;
    padding: 4rem 1rem;
    color: var(--gray-400);
  }
  .wh-empty .big-icon { font-size: 3rem; display: block; margin-bottom: 0.75rem; opacity: 0.5; }

  /* Active filter badge */
  .wh-active-filter {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    background: #eef2ff;
    color: var(--primary);
    border: 1px solid #c7d2fe;
    border-radius: 20px;
    padding: 0.15rem 0.55rem;
    font-size: 0.72rem;
    font-weight: 600;
  }
  .wh-active-filter a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 800;
    line-height: 1;
  }

  /* ── DARK MODE ─────────────────────────────────── */
  [data-theme="dark"] .wh-filter-bar  { background: var(--gray-100); border-color: var(--gray-200); }
  [data-theme="dark"] .wh-filter-group select,
  [data-theme="dark"] .wh-filter-group input { background: var(--gray-200); border-color: var(--gray-300); color: var(--gray-900); }
  [data-theme="dark"] .wh-tabs        { background: var(--gray-200); border-color: var(--gray-300); }
  [data-theme="dark"] .wh-tab.active  { background: var(--gray-100); }
  [data-theme="dark"] .wh-sort-btn    { background: var(--gray-100); border-color: var(--gray-200); color: var(--gray-700); }
  [data-theme="dark"] .wh-sort-btn.active { background: var(--primary); color: #fff; }
  [data-theme="dark"] .wh-table-card  { background: var(--gray-100); border-color: var(--gray-200); }
  [data-theme="dark"] .wh-table-header{ background: var(--gray-200); border-bottom-color: var(--gray-300); color: var(--gray-900); }
  [data-theme="dark"] .wh-group-row   { border-bottom-color: var(--gray-200); }
  [data-theme="dark"] .wh-group-header:hover { background: var(--gray-200); }
  [data-theme="dark"] .wh-group-packets { background: var(--gray-50); border-top-color: var(--gray-200); }
  [data-theme="dark"] .wh-pkt-row     { border-bottom-color: var(--gray-200); }
  [data-theme="dark"] .wh-page-btn    { background: var(--gray-100); border-color: var(--gray-200); color: var(--gray-700); }
  [data-theme="dark"] .wh-pagination  { border-top-color: var(--gray-200); }
  [data-theme="dark"] .wh-active-filter { background: var(--primary-faint); border-color: var(--primary-dark); }
</style>

<div class="container py-4 wh-container">

  <!-- Page Header -->
  <div class="page-header">
    <h1>&#x1F4E6; Warehouse Inventory</h1>
    <p>Browse, search and filter all packets currently available in the warehouse.</p>
  </div>

  <?php if (isset($db_error)): ?>
  <div class="flash-error mb-3" role="alert"><span>&#x274C; <?= htmlspecialchars($db_error) ?></span></div>
  <?php endif; ?>

  <!-- FILTER BAR -->
  <div class="wh-filter-bar">
    <div class="wh-filter-bar-title">&#x1F50D; Search &amp; Filter</div>
    <form method="GET" action="warehouse_inventory.php" id="wh-filter-form">
      <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">
      <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
      <input type="hidden" name="page" value="1">

      <div class="wh-filter-grid">
        <!-- Packet Number Search -->
        <div class="wh-filter-group" style="grid-column: span 2;">
          <label for="wh-q">Packet Number</label>
          <input type="text" id="wh-q" name="q" value="<?= htmlspecialchars($q) ?>"
                 placeholder="Search by QR / Packet ID…">
        </div>

        <!-- Category -->
        <div class="wh-filter-group">
          <label for="wh-cat">Category</label>
          <select id="wh-cat" name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Brand -->
        <div class="wh-filter-group">
          <label for="wh-brand">Brand</label>
          <select id="wh-brand" name="brand">
            <option value="">All Brands</option>
            <?php foreach ($brands as $b): ?>
            <option value="<?= htmlspecialchars($b) ?>" <?= $brand === $b ? 'selected' : '' ?>>
              <?= htmlspecialchars($b) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- GSM -->
        <div class="wh-filter-group">
          <label for="wh-gsm">GSM</label>
          <select id="wh-gsm" name="gsm">
            <option value="">All GSM</option>
            <?php foreach ($gsms as $g): ?>
            <option value="<?= (int)$g ?>" <?= $gsm == $g ? 'selected' : '' ?>><?= (int)$g ?> GSM</option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Size -->
        <div class="wh-filter-group">
          <label for="wh-size">Size (ft)</label>
          <input type="text" id="wh-size" name="size" value="<?= htmlspecialchars($size) ?>" placeholder="e.g. 12x9">
        </div>

        <!-- Color -->
        <div class="wh-filter-group">
          <label for="wh-color">Color</label>
          <input type="text" id="wh-color" name="color" value="<?= htmlspecialchars($color) ?>" placeholder="e.g. Blue">
        </div>
      </div>

      <div class="wh-filter-actions">
        <button type="submit" class="btn btn-primary btn-sm" style="font-weight:700;">&#x1F50D; Apply Filters</button>
        <a href="warehouse_inventory.php?mode=<?= $mode ?>&sort=<?= $sort ?>" class="btn btn-outline-secondary btn-sm">&#x274C; Clear</a>

        <!-- Active filter badges -->
        <?php if ($q):       echo '<span class="wh-active-filter">Packet: ' . htmlspecialchars($q)       . ' <a href="' . buildQS(['q'=>'','page'=>1])       . '">&times;</a></span>'; endif; ?>
        <?php if ($category):echo '<span class="wh-active-filter">Cat: '   . htmlspecialchars($category) . ' <a href="' . buildQS(['category'=>'','page'=>1]) . '">&times;</a></span>'; endif; ?>
        <?php if ($brand):   echo '<span class="wh-active-filter">Brand: ' . htmlspecialchars($brand)    . ' <a href="' . buildQS(['brand'=>'','page'=>1])    . '">&times;</a></span>'; endif; ?>
        <?php if ($gsm):     echo '<span class="wh-active-filter">GSM: '   . htmlspecialchars($gsm)      . ' <a href="' . buildQS(['gsm'=>'','page'=>1])      . '">&times;</a></span>'; endif; ?>
        <?php if ($size):    echo '<span class="wh-active-filter">Size: '  . htmlspecialchars($size)     . ' <a href="' . buildQS(['size'=>'','page'=>1])     . '">&times;</a></span>'; endif; ?>
        <?php if ($color):   echo '<span class="wh-active-filter">Color: ' . htmlspecialchars($color)    . ' <a href="' . buildQS(['color'=>'','page'=>1])    . '">&times;</a></span>'; endif; ?>
      </div>
    </form>
  </div>

  <!-- VIEW MODE + SORT BAR -->
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">

    <!-- View Mode Tabs -->
    <div class="wh-tabs">
      <a href="<?= buildQS(['mode'=>'summary','page'=>1]) ?>"
         class="wh-tab <?= $mode==='summary' ? 'active' : '' ?>">
        &#x1F4CA; Stock Summary
      </a>
      <a href="<?= buildQS(['mode'=>'detail','page'=>1]) ?>"
         class="wh-tab <?= $mode==='detail' ? 'active' : '' ?>">
        &#x1F4CB; Packet Details
      </a>
    </div>

    <!-- Sort Options -->
    <div class="wh-sort-bar">
      <span>Sort by:</span>
      <?php
      $sorts = [
        'newest'   => '&#x1F553; Newest',
        'oldest'   => '&#x23F3; Oldest',
        'category' => 'Category',
        'brand'    => 'Brand',
        'gsm'      => 'GSM',
        'size'     => 'Size',
        'color'    => 'Color',
      ];
      foreach ($sorts as $sv => $sl): ?>
      <a href="<?= buildQS(['sort'=>$sv,'page'=>1]) ?>"
         class="wh-sort-btn <?= $sort===$sv ? 'active' : '' ?>">
        <?= $sl ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- INVENTORY TABLE (AJAX loaded) -->
  <div class="wh-table-card">
    <div class="wh-table-header">
      <span>
        <?= $mode==='summary' ? '&#x1F4CA; Stock Summary' : '&#x1F4CB; Packet Details' ?>
        — Total in warehouse: <strong><?= number_format($wh_total) ?></strong> packets
      </span>
      <span style="font-size:0.75rem; color:var(--gray-500);">
        <?= $mode==='summary' ? 'Click any row to expand individual packets' : 'Showing ' . $per_page . ' per page' ?>
      </span>
    </div>
    <div id="wh-content">
      <div style="padding:2rem; text-align:center; color:var(--gray-400);">&#x23F3; Loading inventory…</div>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/app.js" defer></script>

<script>
(function() {
  'use strict';

  var PARAMS = {
    mode:     <?= json_encode($mode) ?>,
    q:        <?= json_encode($q) ?>,
    brand:    <?= json_encode($brand) ?>,
    category: <?= json_encode($category) ?>,
    gsm:      <?= json_encode($gsm) ?>,
    size:     <?= json_encode($size) ?>,
    color:    <?= json_encode($color) ?>,
    sort:     <?= json_encode($sort) ?>,
    page:     <?= $page ?>,
    per_page: <?= $per_page ?>,
  };

  var contentEl = document.getElementById('wh-content');
  var expandedGroups = {};

  function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = String(str || '');
    return d.innerHTML;
  }

  function buildApiUrl(overrides) {
    var p = Object.assign({}, PARAMS, overrides);
    var qs = Object.entries(p)
      .filter(function(e) { return e[1] !== '' && e[1] !== null; })
      .map(function(e) { return encodeURIComponent(e[0]) + '=' + encodeURIComponent(e[1]); })
      .join('&');
    return 'api/warehouse_packets.php?' + qs;
  }

  function sizeFmt(sz) {
    if (!sz || sz === 'N/A' || sz === '-') return '';
    return sz + (sz.indexOf('ft') === -1 ? ' ft' : '');
  }

  // ── Render Summary mode ──────────────────────────────────────────
  function renderSummary(data) {
    if (!data.success) {
      contentEl.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--danger);">&#x274C; ' + escHtml(data.message) + '</div>';
      return;
    }

    if (!data.rows || data.rows.length === 0) {
      contentEl.innerHTML = '<div class="wh-empty"><span class="big-icon">&#x1F4E6;</span><p>No stock found matching your filters.</p></div>';
      return;
    }

    var html = '';
    data.rows.forEach(function(row, ri) {
      var gkey = [row.category, row.brand, row.gsm, row.size, row.color].join('|');
      html += '<div class="wh-group-row" data-gkey="' + escHtml(gkey) + '">';
      html += '<div class="wh-group-header" data-ri="' + ri + '" onclick="toggleGroup(' + ri + ', this)">'
           + '<span class="badge" style="background:#eef2ff;color:var(--primary);font-size:0.82rem;font-weight:700;">' + escHtml(row.category) + '</span>'
           + '<span class="badge" style="background:#ecfdf5;color:#047857;font-size:0.82rem;font-weight:700;">'    + escHtml(row.brand)    + '</span>'
           + '<span class="spec-pill">' + escHtml(row.gsm) + ' GSM</span>'
           + (sizeFmt(row.size) ? '<span class="spec-pill">' + escHtml(sizeFmt(row.size)) + '</span>' : '')
           + '<span class="spec-pill">' + escHtml(row.color) + '</span>'
           + '<span class="badge bg-success ms-2" style="font-size:0.82rem; font-weight:800;">'
           + row.qty + ' Pkts'
           + '</span>'
           + '<span class="ms-2" style="font-size:0.72rem;color:var(--gray-500);">'
           + '&#x1F4E5; First: ' + escHtml(row.first_received_fmt)
           + ' &nbsp;|&nbsp; Last: ' + escHtml(row.last_received_fmt)
           + '</span>'
           + '<span class="wh-expand-chevron">&#x25B6;</span>'
           + '</div>';

      // Expandable packet list placeholder
      html += '<div class="wh-group-packets" id="wh-grp-' + ri + '">'
           + '<div class="wh-group-pkt-loading" id="wh-grp-loading-' + ri + '">Click to load packets…</div>'
           + '</div>';
      html += '</div>';
    });

    // Pagination
    if (data.total_pages > 1) {
      html += renderPagination(data.page, data.total_pages, data.total_groups, 'groups');
    } else {
      html += '<div style="padding:0.5rem 1.25rem; font-size:0.75rem; color:var(--gray-400); border-top:1px solid var(--gray-100);">'
            + data.total_groups + ' group(s)</div>';
    }

    contentEl.innerHTML = html;
  }

  // ── Render Detail mode ──────────────────────────────────────────
  function renderDetail(data) {
    if (!data.success) {
      contentEl.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--danger);">&#x274C; ' + escHtml(data.message) + '</div>';
      return;
    }
    if (!data.rows || data.rows.length === 0) {
      contentEl.innerHTML = '<div class="wh-empty"><span class="big-icon">&#x1F4E6;</span><p>No packets found matching your filters.</p></div>';
      return;
    }

    var html = '<div class="table-responsive"><table class="table table-hover align-middle mb-0">'
             + '<thead class="table-light"><tr>'
             + '<th class="ps-4">Packet QR ID</th>'
             + '<th>Category</th><th>Brand</th><th>GSM</th><th>Size</th><th>Color</th>'
             + '<th class="text-end pe-4">Received</th>'
             + '</tr></thead><tbody>';

    data.rows.forEach(function(row) {
      html += '<tr>'
           + '<td class="ps-4"><span style="font-family:var(--font-mono);font-size:0.78rem;font-weight:600;color:var(--primary);">'
           + escHtml(row.qr_id) + '</span></td>'
           + '<td><span class="badge" style="background:#eef2ff;color:var(--primary);font-size:0.78rem;">' + escHtml(row.category) + '</span></td>'
           + '<td><span class="badge" style="background:#ecfdf5;color:#047857;font-size:0.78rem;">' + escHtml(row.brand) + '</span></td>'
           + '<td class="fw-bold">' + escHtml(row.gsm) + ' GSM</td>'
           + '<td>' + escHtml(sizeFmt(row.size)) + '</td>'
           + '<td><span class="badge bg-light text-dark border">' + escHtml(row.color) + '</span></td>'
           + '<td class="text-end pe-4" style="font-size:0.78rem;color:var(--gray-500);">' + escHtml(row.received_fmt) + '</td>'
           + '</tr>';
    });

    html += '</tbody></table></div>';

    if (data.total_pages > 1) {
      html += renderPagination(data.page, data.total_pages, data.total_packets, 'packets');
    } else {
      html += '<div style="padding:0.5rem 1.25rem; font-size:0.75rem; color:var(--gray-400); border-top:1px solid var(--gray-100);">'
            + data.total_packets + ' packet(s)</div>';
    }

    contentEl.innerHTML = html;
  }

  // ── Pagination renderer ──────────────────────────────────────────
  function renderPagination(currentPage, totalPages, totalItems, unit) {
    var html = '<div class="wh-pagination">';

    // Prev
    if (currentPage > 1) {
      html += '<a href="#" class="wh-page-btn" onclick="loadPage(' + (currentPage-1) + ');return false;">&laquo; Prev</a>';
    } else {
      html += '<span class="wh-page-btn disabled">&laquo; Prev</span>';
    }

    // Page numbers (show up to 7 around current)
    var start = Math.max(1, currentPage - 3);
    var end   = Math.min(totalPages, currentPage + 3);
    if (start > 1) html += '<span class="wh-page-btn disabled">…</span>';
    for (var i = start; i <= end; i++) {
      html += '<a href="#" class="wh-page-btn ' + (i===currentPage?'active':'') + '" data-pg="' + i + '" onclick="loadPage(' + i + ');return false;">' + i + '</a>';
    }
    if (end < totalPages) html += '<span class="wh-page-btn disabled">…</span>';

    // Next
    if (currentPage < totalPages) {
      html += '<a href="#" class="wh-page-btn" onclick="loadPage(' + (currentPage+1) + ');return false;">Next &raquo;</a>';
    } else {
      html += '<span class="wh-page-btn disabled">Next &raquo;</span>';
    }

    html += '<span style="font-size:0.72rem;color:var(--gray-400);">Page ' + currentPage + ' of ' + totalPages + ' &mdash; ' + totalItems + ' ' + unit + '</span>';
    html += '</div>';
    return html;
  }

  // ── Load page ────────────────────────────────────────────────────
  window.loadPage = function(pg) {
    PARAMS.page = pg;
    loadInventory();
  };

  // ── Group expand toggle ──────────────────────────────────────────
  window.toggleGroup = function(ri, hdrEl) {
    var pktDiv     = document.getElementById('wh-grp-' + ri);
    var loadingDiv = document.getElementById('wh-grp-loading-' + ri);
    if (!pktDiv) return;

    var isOpen = pktDiv.classList.contains('show');
    hdrEl.classList.toggle('open', !isOpen);
    pktDiv.classList.toggle('show', !isOpen);

    if (!isOpen && !expandedGroups[ri]) {
      // Find the row's data attributes
      var rowEl = hdrEl.closest('.wh-group-row');
      var gkey  = rowEl ? rowEl.getAttribute('data-gkey') : '';
      var parts = gkey ? gkey.split('|') : [];
      if (parts.length < 5) { if (loadingDiv) loadingDiv.textContent = 'Cannot identify group.'; return; }

      if (loadingDiv) loadingDiv.textContent = '⏳ Loading packets…';

      var url = 'api/warehouse_packets.php?expand_group=1'
              + '&grp_category=' + encodeURIComponent(parts[0])
              + '&grp_brand='    + encodeURIComponent(parts[1])
              + '&grp_gsm='      + encodeURIComponent(parts[2])
              + '&grp_size='     + encodeURIComponent(parts[3])
              + '&grp_color='    + encodeURIComponent(parts[4]);

      fetch(url)
        .then(function(r) { return r.json(); })
        .then(function(data) {
          expandedGroups[ri] = true;
          if (!data.success) {
            if (loadingDiv) loadingDiv.innerHTML = '<span style="color:var(--danger);">&#x274C; ' + escHtml(data.message) + '</span>';
            return;
          }
          if (!data.packets || data.packets.length === 0) {
            if (loadingDiv) loadingDiv.textContent = 'No packets found.';
            return;
          }
          var html = '';
          data.packets.forEach(function(pkt, pi) {
            html += '<div class="wh-pkt-row">'
                 + '<span style="font-size:0.7rem;color:var(--gray-400);width:28px;flex-shrink:0;">' + (pi+1) + '</span>'
                 + '<span class="wh-pkt-qr">' + escHtml(pkt.qr_id) + '</span>'
                 + '<span style="font-size:0.73rem;color:var(--gray-500);white-space:nowrap;">' + escHtml(pkt.received_fmt) + '</span>'
                 + '<span class="badge bg-warning text-dark" style="font-size:0.68rem;">warehouse</span>'
                 + '</div>';
          });
          pktDiv.innerHTML = html;
        })
        .catch(function(err) {
          if (loadingDiv) loadingDiv.innerHTML = '<span style="color:var(--danger);">Network error</span>';
          console.error(err);
        });
    }
  };

  // ── Main inventory loader ─────────────────────────────────────────
  function loadInventory() {
    contentEl.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--gray-400);">&#x23F3; Loading…</div>';
    expandedGroups = {};

    fetch(buildApiUrl({}))
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (PARAMS.mode === 'summary') {
          renderSummary(data);
        } else {
          renderDetail(data);
        }
      })
      .catch(function(err) {
        contentEl.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--danger);">&#x274C; Network error. Please refresh.</div>';
        console.error(err);
      });
  }

  // Boot
  loadInventory();

})();
</script>
</body>
</html>
