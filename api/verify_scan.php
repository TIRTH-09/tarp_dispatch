<?php
// api/verify_scan.php — Backend AJAX for scanner
require_once '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$qr_id = isset($_POST['qr_id']) ? trim($_POST['qr_id']) : '';
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

if (!$qr_id || !$order_id) {
    echo json_encode(['success' => false, 'message' => 'Missing QR ID or Order ID.']);
    exit;
}

try {
    // 1. Fetch Order details
    $stmtOrder = $pdo->prepare("SELECT * FROM dispatch_orders WHERE id = ?");
    $stmtOrder->execute([$order_id]);
    $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Dispatch order not found.']);
        exit;
    }

    if ($order['status'] === 'completed') {
        echo json_encode(['success' => false, 'message' => 'This order is already completely fulfilled.']);
        exit;
    }

    // 2. Fetch Packet details
    $stmtPacket = $pdo->prepare("SELECT * FROM packets WHERE qr_id = ?");
    $stmtPacket->execute([$qr_id]);
    $packet = $stmtPacket->fetch(PDO::FETCH_ASSOC);

    if (!$packet) {
        echo json_encode(['success' => false, 'message' => "QR Code not recognized in system."]);
        exit;
    }

    if ($packet['status'] === 'dispatched') {
        echo json_encode(['success' => false, 'message' => "This packet has already been dispatched!"]);
        exit;
    }

    if ($packet['status'] !== 'warehouse') {
        echo json_encode(['success' => false, 'message' => "Scan Rejected: Packet is currently in '{$packet['status']}' status. Only packets received into Warehouse can be dispatched."]);
        exit;
    }

    // 3. Validate specs match
    if ((int)$packet['gsm'] !== (int)$order['gsm'] ||
        $packet['size'] !== $order['size'] ||
        strtolower(trim($packet['color'])) !== strtolower(trim($order['color'])) ||
        (!empty($order['category']) && !empty($packet['category']) && strcasecmp(trim($packet['category']), trim($order['category'])) !== 0) ||
        (!empty($order['brand']) && !empty($packet['brand']) && strcasecmp(trim($packet['brand']), trim($order['brand'])) !== 0)) {
        
        $msg = "Spec mismatch! Needed: " . (!empty($order['category']) ? "{$order['category']}, " : "") . (!empty($order['brand']) ? "{$order['brand']}, " : "") . "{$order['gsm']} GSM, {$order['size']} ft, {$order['color']}. " .
               "Got: " . (!empty($packet['category']) ? "{$packet['category']}, " : "") . (!empty($packet['brand']) ? "{$packet['brand']}, " : "") . "{$packet['gsm']} GSM, {$packet['size']} ft, {$packet['color']}.";
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    // 4. Update Packet and Order within a transaction
    $pdo->beginTransaction();

    $updPacket = $pdo->prepare("UPDATE packets SET status = 'dispatched', dispatch_order_id = ?, dispatched_at = NOW() WHERE id = ?");
    $updPacket->execute([$order['id'], $packet['id']]);

    $newScannedQty = $order['scanned_qty'] + 1;
    $newStatus = ($newScannedQty >= $order['target_qty']) ? 'completed' : (($newScannedQty > 0) ? 'in_progress' : 'pending');

    $updOrder = $pdo->prepare("UPDATE dispatch_orders SET scanned_qty = ?, status = ? WHERE id = ?");
    $updOrder->execute([$newScannedQty, $newStatus, $order['id']]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Verified and Dispatched!',
        'scanned_qty' => $newScannedQty,
        'target_qty' => $order['target_qty'],
        'order_completed' => ($newStatus === 'completed')
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
