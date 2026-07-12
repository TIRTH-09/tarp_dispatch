<?php
// api/verify_warehouse_receive.php
// Continuous Warehouse Receiving endpoint: Production (status='printed') -> Warehouse (status='warehouse')
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$qr_id    = trim($_POST['qr_id'] ?? '');
$operator = trim($_POST['operator'] ?? '');

if ($qr_id === '') {
    echo json_encode(['success' => false, 'message' => 'Missing Packet QR ID.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Lock packet record
    $stmt = $pdo->prepare("SELECT * FROM packets WHERE qr_id = ? FOR UPDATE");
    $stmt->execute([$qr_id]);
    $packet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$packet) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "❌ Scan Rejected: Packet '{$qr_id}' not found in database."]);
        exit;
    }

    // 2. Gatekeeper status check
    if ($packet['status'] === 'warehouse') {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "❌ Scan Rejected: Packet '{$qr_id}' is ALREADY received into Warehouse inventory!"]);
        exit;
    }

    if ($packet['status'] === 'dispatched') {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "❌ Scan Rejected: Packet '{$qr_id}' has already been DISPATCHED to a customer!"]);
        exit;
    }

    if (!in_array($packet['status'], ['production', 'printed'], true)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "❌ Scan Rejected: Packet '{$qr_id}' is in state '{$packet['status']}'. Only Production packets can be accepted."]);
        exit;
    }

    // 3. Update packet: Production -> Warehouse
    $updateStmt = $pdo->prepare(
        "UPDATE packets 
         SET status = 'warehouse', 
             warehouse_received_at = NOW(), 
             warehouse_operator = ? 
         WHERE id = ?"
    );
    $updateStmt->execute([$operator !== '' ? $operator : null, $packet['id']]);

    // 4. Fetch updated warehouse inventory total
    $stmtWhTotal = $pdo->query("SELECT COUNT(*) FROM packets WHERE status = 'warehouse'");
    $wh_total = (int)$stmtWhTotal->fetchColumn();

    $pdo->commit();

    echo json_encode([
        'success'  => true,
        'message'  => "✔ Received into Warehouse: {$qr_id} ({$packet['gsm']} GSM | {$packet['size']} | {$packet['color']})",
        'packet'   => [
            'qr_id'    => $packet['qr_id'],
            'category' => $packet['category'] ?: 'Tarpaulin',
            'brand'    => $packet['brand'] ?: 'Esslene',
            'gsm'      => $packet['gsm'],
            'size'     => $packet['size'],
            'color'    => $packet['color'],
            'received_time' => date('h:i:s A')
        ],
        'wh_total' => $wh_total
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'System error during receiving: ' . $e->getMessage()]);
}
