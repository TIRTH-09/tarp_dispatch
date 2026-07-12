<?php
/**
 * api/history_order_detail.php
 * Returns grouped product summary + individual dispatched packets for one order.
 *
 * GET params:
 *   order_id = N
 *
 * Response JSON:
 *   { success: true, order_id: N, groups: [...] }
 *   Each group: { category, brand, gsm, size, color, qty, packets: [...] }
 *   Each packet: { qr_id, dispatched_at_fmt, status }
 */

header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order_id.']);
    exit;
}

try {
    // ── Step 1: Get all packets dispatched under this order ──────────
    $stmtPackets = $pdo->prepare("
        SELECT
            p.qr_id,
            COALESCE(p.category, 'Tarpaulin') AS category,
            COALESCE(p.brand,    'Esslene')   AS brand,
            p.gsm,
            p.size,
            p.color,
            p.status,
            COALESCE(p.dispatched_at, p.created_at) AS disp_time
        FROM packets p
        WHERE p.dispatch_order_id = :order_id
        ORDER BY disp_time ASC
    ");
    $stmtPackets->execute([':order_id' => $order_id]);
    $packets = $stmtPackets->fetchAll(PDO::FETCH_ASSOC);

    // ── Step 2: Group packets by category, brand, gsm, size, color ──
    $groups = [];
    $groupIndex = [];

    foreach ($packets as $pkt) {
        $key = implode('|', [
            $pkt['category'], $pkt['brand'],
            $pkt['gsm'], $pkt['size'], $pkt['color']
        ]);

        if (!isset($groupIndex[$key])) {
            $groupIndex[$key] = count($groups);
            $groups[] = [
                'category' => $pkt['category'],
                'brand'    => $pkt['brand'],
                'gsm'      => $pkt['gsm'],
                'size'     => $pkt['size'],
                'color'    => $pkt['color'],
                'qty'      => 0,
                'packets'  => [],
            ];
        }

        $idx = $groupIndex[$key];
        $groups[$idx]['qty']++;
        $groups[$idx]['packets'][] = [
            'qr_id'          => $pkt['qr_id'],
            'dispatched_fmt' => $pkt['disp_time']
                ? date('d M Y, H:i', strtotime($pkt['disp_time'])) : '—',
            'status'         => $pkt['status'],
        ];
    }

    echo json_encode([
        'success'  => true,
        'order_id' => $order_id,
        'groups'   => $groups,
        'total'    => count($packets),
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
