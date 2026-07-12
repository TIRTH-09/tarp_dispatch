<?php
// api/generate_packet.php
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gsm      = isset($_POST['gsm'])      ? trim($_POST['gsm'])      : '';
    $size     = isset($_POST['size'])     ? trim($_GET['size'] ?? $_POST['size'])     : 'N/A';
    $color    = isset($_POST['color'])    ? trim($_POST['color'])    : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : 'Tarpaulin';
    $brand    = isset($_POST['brand']) && in_array(trim($_POST['brand']), ['Esslene', 'Essguard'], true) ? trim($_POST['brand']) : 'Esslene';

    // Create a Unique ID combining 'PKT', the current timestamp, and a random number
    $qr_id = 'PKT-' . time() . '-' . rand(100, 999);

    // Insert into database
    $stmt = $pdo->prepare("INSERT INTO packets (qr_id, gsm, size, color, category, brand, status, warehouse_received_at) VALUES (?, ?, ?, ?, ?, ?, 'production', NULL)");
    
    if ($stmt->execute([$qr_id, $gsm, $size, $color, $category, $brand])) {
        // Redirect to the printing page, passing the data through the URL
        header("Location: ../print_label.php?qr_id=" . urlencode($qr_id) . "&gsm=" . urlencode($gsm) . "&size=" . urlencode($size) . "&color=" . urlencode($color) . "&category=" . urlencode($category) . "&brand=" . urlencode($brand));
        exit;
    } else {
        echo "Database Error: Could not save the packet.";
    }
}
?>