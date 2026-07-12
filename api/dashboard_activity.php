<?php
/**
 * api/dashboard_activity.php
 * Returns grouped + individual packet data for dashboard activity modals.
 *
 * GET params:
 *   type = produced | received | dispatched
 *
 * Response JSON:
 *   { success: true, groups: [...], total: N }
 *   Each group: { category, brand, gsm, size, color, qty, first_time, last_time, packets: [...] }
 *   Each packet: { qr_id, activity_date, activity_time, status }
 */

header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$allowed = ['produced', 'received', 'dispatched'];
if (!in_array($type, $allowed, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid type.']);
    exit;
}

try {
    // Build the WHERE clause and the time column based on type
    if ($type === 'produced') {
        $where      = "DATE(p.created_at) = CURDATE()";
        $time_col   = "p.created_at";
    } elseif ($type === 'received') {
        $where      = "p.warehouse_received_at IS NOT NULL AND DATE(p.warehouse_received_at) = CURDATE()";
        $time_col   = "p.warehouse_received_at";
    } else { // dispatched
        $where      = "(p.dispatched_at IS NOT NULL AND DATE(p.dispatched_at) = CURDATE()) 
                       OR (p.dispatched_at IS NULL AND p.status = 'dispatched' AND DATE(p.created_at) = CURDATE())";
        $time_col   = "COALESCE(p.dispatched_at, p.created_at)";
    }

    // ── Step 1: Fetch grouped summary ───────────────────────────────
    $sqlGroups = "
        SELECT
            COALESCE(p.category, 'Tarpaulin') AS category,
            COALESCE(p.brand,    'Esslene')   AS brand,
            p.gsm,
            p.size,
            p.color,
            COUNT(*)                          AS qty,
            MIN({$time_col})                  AS first_time,
            MAX({$time_col})                  AS last_time
        FROM packets p
        WHERE {$where}
        GROUP BY
            COALESCE(p.category, 'Tarpaulin'),
            COALESCE(p.brand,    'Esslene'),
            p.gsm, p.size, p.color
        ORDER BY first_time ASC
    ";
    $stmtGroups = $pdo->query($sqlGroups);
    $groups = $stmtGroups->fetchAll(PDO::FETCH_ASSOC);

    // ── Step 2: Fetch all individual packets for today's activity ──
    $sqlPackets = "
        SELECT
            p.qr_id,
            DATE({$time_col})        AS activity_date,
            TIME({$time_col})        AS activity_time,
            p.status,
            COALESCE(p.category, 'Tarpaulin') AS category,
            COALESCE(p.brand,    'Esslene')   AS brand,
            p.gsm,
            p.size,
            p.color
        FROM packets p
        WHERE {$where}
        ORDER BY {$time_col} ASC
    ";
    $stmtPackets = $pdo->query($sqlPackets);
    $all_packets = $stmtPackets->fetchAll(PDO::FETCH_ASSOC);

    // ── Step 3: Attach packets to their groups ───────────────────────
    // Build a lookup key: category|brand|gsm|size|color
    $packetsByGroup = [];
    foreach ($all_packets as $pkt) {
        $key = implode('|', [
            $pkt['category'], $pkt['brand'],
            $pkt['gsm'], $pkt['size'], $pkt['color']
        ]);
        $packetsByGroup[$key][] = [
            'qr_id'         => $pkt['qr_id'],
            'activity_date' => $pkt['activity_date'],
            'activity_time' => $pkt['activity_time'],
            'status'        => $pkt['status'],
        ];
    }

    $total = 0;
    foreach ($groups as &$grp) {
        $key = implode('|', [
            $grp['category'], $grp['brand'],
            $grp['gsm'], $grp['size'], $grp['color']
        ]);
        $grp['packets'] = isset($packetsByGroup[$key]) ? $packetsByGroup[$key] : [];
        $total += (int)$grp['qty'];

        // Format times for display
        $grp['first_time_fmt'] = $grp['first_time']
            ? date('d M, H:i', strtotime($grp['first_time'])) : '—';
        $grp['last_time_fmt']  = $grp['last_time']
            ? date('d M, H:i', strtotime($grp['last_time']))  : '—';
    }
    unset($grp);

    echo json_encode([
        'success' => true,
        'type'    => $type,
        'total'   => $total,
        'groups'  => $groups,
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
