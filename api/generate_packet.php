<?php
// api/generate_packet.php
require '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gsm = $_POST['gsm'];
    $size = $_POST['size'];
    $color = $_POST['color'];

    // Create a Unique ID combining 'PKT', the current timestamp, and a random number
    $qr_id = 'PKT-' . time() . '-' . rand(100, 999);

    // Insert into database
    $stmt = $pdo->prepare("INSERT INTO packets (qr_id, gsm, size, color, status, warehouse_received_at) VALUES (?, ?, ?, ?, 'warehouse', NOW())");
    
    if ($stmt->execute([$qr_id, $gsm, $size, $color])) {
        // Redirect to the printing page, passing the data through the URL
        header("Location: ../print_label.php?qr_id=$qr_id&gsm=$gsm&size=$size&color=$color");
        exit;
    } else {
        echo "Database Error: Could not save the packet.";
    }
}
?>