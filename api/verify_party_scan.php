<?php
// api/verify_party_scan.php — Continuous verification for Party-wise Smart Dispatch
header('Content-Type: application/json');
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$qr_id    = isset($_POST['qr_id'])    ? trim($_POST['qr_id'])    : '';
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

if ($qr_id === '' || !$order_id) {
    echo json_encode(['success' => false, 'message' => 'Missing QR ID or Order ID.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Lock and check the dispatch order
    $stmtOrder = $pdo->prepare("SELECT * FROM dispatch_orders WHERE id = ? FOR UPDATE");
    $stmtOrder->execute([$order_id]);
    $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Dispatch order not found.']);
        exit;
    }

    if ($order['status'] === 'completed') {
        // Fetch items just to return updated UI state
        $stmtItems = $pdo->prepare("SELECT * FROM dispatch_items WHERE order_id = ? ORDER BY id ASC");
        $stmtItems->execute([$order_id]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => 'This Party Dispatch Order (# ' . $order_id . ') is already completely fulfilled!',
            'order_completed' => true,
            'items' => $items
        ]);
        exit;
    }

    // 2. Lock and check the packet
    $stmtPkt = $pdo->prepare("SELECT * FROM packets WHERE qr_id = ? FOR UPDATE");
    $stmtPkt->execute([$qr_id]);
    $packet = $stmtPkt->fetch(PDO::FETCH_ASSOC);

    if (!$packet) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "Scan Rejected: Packet QR ID ('{$qr_id}') not found in database."]);
        exit;
    }

    // Verify packet status (must be warehouse)
    if ($packet['status'] === 'dispatched') {
        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => "Scan Rejected: Packet #{$qr_id} is already DISPATCHED! (Dispatched at: " . ($packet['dispatched_at'] ? date('d M Y H:i', strtotime($packet['dispatched_at'])) : 'Unknown time') . ")"
        ]);
        exit;
    }

    if ($packet['status'] === 'printed') {
        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => "Scan Rejected: Packet #{$qr_id} is still in 'Printed' status. It must be received in Warehouse before dispatching."
        ]);
        exit;
    }

    if ($packet['status'] !== 'warehouse') {
        $pdo->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => "Scan Rejected: Packet #{$qr_id} is not available in Warehouse (Current status: {$packet['status']})."
        ]);
        exit;
    }

    // 3. Fetch all dispatch items for this order
    $stmtItems = $pdo->prepare("SELECT * FROM dispatch_items WHERE order_id = ? FOR UPDATE");
    $stmtItems->execute([$order_id]);
    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "Scan Rejected: No line items found for Order #{$order_id}."]);
        exit;
    }

    // 4. Match packet against pending dispatch items
    // Match logic: Category, Brand, GSM, Size (where applicable/or normalized), Color
    $pkt_cat   = isset($packet['category']) && $packet['category'] ? trim($packet['category']) : 'Tarpaulin';
    $pkt_brand = isset($packet['brand']) && $packet['brand']       ? trim($packet['brand'])    : 'Esslene';
    $pkt_gsm   = (int)$packet['gsm'];
    $pkt_size  = trim($packet['size']);
    $pkt_color = trim($packet['color']);

    $matched_item = null;
    $specification_found_but_full = false;
    $matching_full_item = null;

    foreach ($items as &$item) {
        $item_cat   = isset($item['category']) && $item['category'] ? trim($item['category']) : 'Tarpaulin';
        $item_brand = isset($item['brand']) && $item['brand']       ? trim($item['brand'])    : 'Esslene';
        $item_gsm   = (int)$item['gsm'];
        $item_size  = trim($item['size']);
        $item_color = trim($item['color']);

        // Check exact match
        $catMatch   = strcasecmp($pkt_cat, $item_cat) === 0;
        $brandMatch = strcasecmp($pkt_brand, $item_brand) === 0;
        $gsmMatch   = ($pkt_gsm === $item_gsm);
        
        // For Size: if both are N/A or Punch/Bike Cover where size is hidden, size matches. Otherwise exact comparison
        $sizeMatch  = (strcasecmp($pkt_size, $item_size) === 0) || 
                      (in_array($item_cat, ['Punch', 'Bike Cover', 'Puncho / Bike Cover']) && ($item_size === 'N/A' || $item_size === '-' || $pkt_size === 'N/A' || $pkt_size === '-'));
                      
        $colorMatch = strcasecmp($pkt_color, $item_color) === 0;

        if ($catMatch && $brandMatch && $gsmMatch && $sizeMatch && $colorMatch) {
            if ($item['scanned_qty'] < $item['required_qty']) {
                $matched_item = &$item;
                break;
            } else {
                $specification_found_but_full = true;
                $matching_full_item = $item;
            }
        }
    }
    unset($item);

    if (!$matched_item) {
        $pdo->rollBack();
        if ($specification_found_but_full) {
            $specStr = "{$pkt_cat} | {$pkt_brand} | {$pkt_gsm} GSM | {$pkt_size} ft | {$pkt_color}";
            echo json_encode([
                'success' => false,
                'message' => "Scan Rejected: Specification Full! All required packets ({$matching_full_item['required_qty']}) for [{$specStr}] have already been fulfilled for this party."
            ]);
        } else {
            $specStr = "{$pkt_cat} | {$pkt_brand} | {$pkt_gsm} GSM | {$pkt_size} ft | {$pkt_color}";
            echo json_encode([
                'success' => false,
                'message' => "Scan Rejected: Wrong Specification! Packet #{$qr_id} [{$specStr}] does not match any pending line item in this customer's dispatch order."
            ]);
        }
        exit;
    }

    // 5. Match found! Update dispatch_items scanned_qty
    $new_item_scanned = $matched_item['scanned_qty'] + 1;
    $stmtUpdateItem = $pdo->prepare("UPDATE dispatch_items SET scanned_qty = ? WHERE id = ?");
    $stmtUpdateItem->execute([$new_item_scanned, $matched_item['id']]);
    $matched_item['scanned_qty'] = $new_item_scanned;

    // 6. Update packet status to 'dispatched' and assign dispatch_order_id
    $stmtUpdatePkt = $pdo->prepare("UPDATE packets SET status = 'dispatched', dispatch_order_id = ?, dispatched_at = NOW() WHERE id = ?");
    $stmtUpdatePkt->execute([$order_id, $packet['id']]);

    // 7. Update dispatch_orders scanned_qty and check if order is complete
    $stmtSum = $pdo->prepare("SELECT SUM(scanned_qty) AS total_scan, SUM(required_qty) AS total_req FROM dispatch_items WHERE order_id = ?");
    $stmtSum->execute([$order_id]);
    $sums = $stmtSum->fetch(PDO::FETCH_ASSOC);

    $total_scan = (int)$sums['total_scan'];
    $total_req  = (int)$sums['total_req'];

    $order_completed = false;
    $new_status = 'in_progress';

    if ($total_scan >= $total_req) {
        $order_completed = true;
        $new_status = 'completed';
    }

    $stmtUpdateOrder = $pdo->prepare("UPDATE dispatch_orders SET scanned_qty = ?, status = ? WHERE id = ?");
    $stmtUpdateOrder->execute([$total_scan, $new_status, $order_id]);

    // Fetch refreshed items list to return to client
    $stmtItemsFresh = $pdo->prepare("SELECT * FROM dispatch_items WHERE order_id = ? ORDER BY id ASC");
    $stmtItemsFresh->execute([$order_id]);
    $fresh_items = $stmtItemsFresh->fetchAll(PDO::FETCH_ASSOC);

    $pdo->commit();

    $specLabel = "{$pkt_gsm} GSM | {$pkt_size} ft | {$pkt_color} ({$matched_item['brand']})";
    $successMsg = "✔ Scan Verified! Packet #{$qr_id} assigned to line item: {$specLabel}. ({$new_item_scanned}/{$matched_item['required_qty']})";

    if ($order_completed) {
        $successMsg = "🎉 PARTY ORDER COMPLETE! All line items for Order #{$order_id} have reached their required quantity.";
    }

    echo json_encode([
        'success' => true,
        'message' => $successMsg,
        'order_completed' => $order_completed,
        'scanned_qty' => $total_scan,
        'target_qty' => $total_req,
        'matched_item_id' => $matched_item['id'],
        'items' => $fresh_items
    ]);
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}
