<?php
// api/generate_qr.php — JSON endpoint for QR generation
require_once '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$gsm   = isset($_POST['gsm']) ? (int)$_POST['gsm'] : 0;
$size  = isset($_POST['size']) ? trim($_POST['size']) : '';
$color = isset($_POST['color']) ? trim($_POST['color']) : '';

if ($gsm <= 0 || $size === '' || $color === '') {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid parameters.']);
    exit;
}

try {
    $qr_id = 'PKT-' . time() . '-' . rand(100, 999);
    $stmt = $pdo->prepare("INSERT INTO packets (qr_id, gsm, size, color, status, warehouse_received_at) VALUES (?, ?, ?, ?, 'warehouse', NOW())");
    $stmt->execute([$qr_id, $gsm, $size, $color]);

    echo json_encode([
        'success' => true,
        'message' => 'Packet generated successfully.',
        'qr_id'   => $qr_id,
        'gsm'     => $gsm,
        'size'    => $size,
        'color'   => $color
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
