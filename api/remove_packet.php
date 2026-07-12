<?php
// api/remove_packet.php — Remove a single packet from the warehouse queue
require_once '../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$packet_id = isset($_POST['packet_id']) ? (int)$_POST['packet_id'] : 0;

if (!$packet_id) {
    echo json_encode(['success' => false, 'message' => 'Missing packet ID.']);
    exit;
}

try {
    // Only allow deleting packets that are still in production/queue (not dispatched)
    $stmt = $pdo->prepare("DELETE FROM packets WHERE id = ? AND status IN ('production', 'warehouse') AND dispatched_at IS NULL");
    $stmt->execute([$packet_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Packet removed from queue.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Packet not found or already processed.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
