<?php
/**
 * includes/header.php
 * Shared page header partial — outputs <html> through <body> + navbar.
 *
 * Expected PHP variables (set before including this file):
 *   $page_title  (string) — <title> text. Defaults to 'ESSEN Dispatch System'
 *   $back_link   (string) — URL for the Back button. If not set, button is hidden.
 *   $back_label  (string) — Label text for the Back button. Defaults to '← Dashboard'
 */

$page_title = isset($page_title) ? $page_title : 'ESSEN Dispatch System';
$back_label = isset($back_label) ? $back_label : '← Dashboard';
?><!DOCTYPE html>
<html lang="en">
<head>
    <script>
        // Prevent theme flashing on load
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> — ESSEN Speciality Films</title>
    <meta name="description" content="ESSEN Speciality Films tarpaulin dispatch and QR label management system.">

    <!-- CDN preconnect for faster resource loading -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>

    <!-- Bootstrap 5.3.0 CSS (render-blocking is acceptable for layout integrity) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Shared app stylesheet (browser-cached after first load) -->
    <link rel="stylesheet" href="assets/style.css?v=2">
</head>
<body>

<!-- Theme Toggle Button -->
<button class="theme-toggle" id="theme-toggle" aria-label="Toggle dark mode" title="Toggle dark mode">
    <span class="icon-moon">🌙</span>
    <span class="icon-sun" style="display:none;">☀️</span>
</button>
<!-- ═══════════════════ NAVBAR ═══════════════════════════ -->
<nav class="app-navbar">
    <a class="navbar-brand" href="index.php">
        <div class="brand-logo-circle">E</div>
        ESSEN SPECIALITY FILMS
    </a>
    <?php if (isset($back_link) && $back_link !== ''): ?>
    <a href="<?= htmlspecialchars($back_link) ?>" class="btn-back" id="btn-back-nav">
        <?= htmlspecialchars($back_label) ?>
    </a>
    <?php endif; ?>
</nav>