<?php
/**
 * api/warehouse_packets.php
 * Serves warehouse inventory data with filtering, sorting, and pagination.
 *
 * GET params:
 *   mode    = summary | detail
 *   q       = packet number search (for detail mode)
 *   brand   = filter
 *   category= filter
 *   gsm     = filter
 *   size    = filter
 *   color   = filter
 *   sort    = newest | oldest | category | brand | gsm | size | color
 *   page    = N (1-based)
 *   per_page= N (default 50)
 *   --- For expand (individual packets of a group):
 *   expand_group = 1
 *   grp_category, grp_brand, grp_gsm, grp_size, grp_color
 */

header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

$mode     = isset($_GET['mode'])     ? trim($_GET['mode'])     : 'summary';
$q        = isset($_GET['q'])        ? trim($_GET['q'])        : '';
$brand    = isset($_GET['brand'])    ? trim($_GET['brand'])    : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$gsm      = isset($_GET['gsm'])      ? trim($_GET['gsm'])      : '';
$size     = isset($_GET['size'])     ? trim($_GET['size'])     : '';
$color    = isset($_GET['color'])    ? trim($_GET['color'])    : '';
$sort     = isset($_GET['sort'])     ? trim($_GET['sort'])     : 'newest';
$page     = max(1, (int)($_GET['page']     ?? 1));
$per_page = max(10, min(200, (int)($_GET['per_page'] ?? 50)));

// ── Expand mode: return individual packets for a grouped row ───────
$expand = !empty($_GET['expand_group']) && $_GET['expand_group'] == '1';

try {
    if ($expand) {
        // Return individual packets for a specific group
        $grp_cat   = trim($_GET['grp_category'] ?? '');
        $grp_brand = trim($_GET['grp_brand']    ?? '');
        $grp_gsm   = (int)($_GET['grp_gsm']     ?? 0);
        $grp_size  = trim($_GET['grp_size']     ?? '');
        $grp_color = trim($_GET['grp_color']    ?? '');

        $stmt = $pdo->prepare("
            SELECT
                p.qr_id,
                p.warehouse_received_at,
                p.status
            FROM packets p
            WHERE p.status = 'warehouse'
              AND COALESCE(p.category, 'Tarpaulin') = :cat
              AND COALESCE(p.brand,    'Esslene')   = :brand
              AND p.gsm   = :gsm
              AND p.size  = :size
              AND p.color = :color
            ORDER BY p.warehouse_received_at ASC
        ");
        $stmt->execute([
            ':cat'   => $grp_cat,
            ':brand' => $grp_brand,
            ':gsm'   => $grp_gsm,
            ':size'  => $grp_size,
            ':color' => $grp_color,
        ]);
        $packets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($packets as $p) {
            $result[] = [
                'qr_id'       => $p['qr_id'],
                'received_fmt'=> $p['warehouse_received_at']
                    ? date('d M Y, H:i', strtotime($p['warehouse_received_at'])) : 'Not recorded',
                'status'      => $p['status'],
            ];
        }

        echo json_encode(['success' => true, 'packets' => $result, 'total' => count($result)]);
        exit;
    }

    // ── Build WHERE clause ───────────────────────────────────────────
    $conditions = ["p.status = 'warehouse'"];
    $params     = [];

    if ($q !== '') {
        $conditions[] = "p.qr_id LIKE :q";
        $params[':q'] = '%' . $q . '%';
    }
    if ($brand !== '') {
        $conditions[] = "COALESCE(p.brand, 'Esslene') = :brand";
        $params[':brand'] = $brand;
    }
    if ($category !== '') {
        $conditions[] = "COALESCE(p.category, 'Tarpaulin') = :category";
        $params[':category'] = $category;
    }
    if ($gsm !== '' && is_numeric($gsm)) {
        $conditions[] = "p.gsm = :gsm";
        $params[':gsm'] = (int)$gsm;
    }
    if ($size !== '') {
        $conditions[] = "p.size LIKE :size";
        $params[':size'] = '%' . $size . '%';
    }
    if ($color !== '') {
        $conditions[] = "p.color LIKE :color";
        $params[':color'] = '%' . $color . '%';
    }

    $whereSQL = implode(' AND ', $conditions);

    // ── Build ORDER BY ───────────────────────────────────────────────
    $orderMap = [
        'newest'   => 'p.warehouse_received_at DESC, p.created_at DESC',
        'oldest'   => 'p.warehouse_received_at ASC,  p.created_at ASC',
        'category' => 'COALESCE(p.category, \'Tarpaulin\') ASC, COALESCE(p.brand, \'Esslene\') ASC',
        'brand'    => 'COALESCE(p.brand, \'Esslene\') ASC, COALESCE(p.category, \'Tarpaulin\') ASC',
        'gsm'      => 'p.gsm ASC',
        'size'     => 'p.size ASC',
        'color'    => 'p.color ASC',
    ];
    $orderSQL = isset($orderMap[$sort]) ? $orderMap[$sort] : $orderMap['newest'];

    // ── SUMMARY MODE: GROUP BY ───────────────────────────────────────
    if ($mode === 'summary') {
        // Count total distinct groups for pagination
        $countSQL = "
            SELECT COUNT(*) FROM (
                SELECT 1
                FROM packets p
                WHERE {$whereSQL}
                GROUP BY COALESCE(p.category,'Tarpaulin'), COALESCE(p.brand,'Esslene'), p.gsm, p.size, p.color
            ) AS grp_count
        ";
        $stmtCount = $pdo->prepare($countSQL);
        $stmtCount->execute($params);
        $total_groups = (int)$stmtCount->fetchColumn();

        $offset = ($page - 1) * $per_page;

        // Build group-level sort
        $groupOrderMap = [
            'newest'   => 'MAX(p.warehouse_received_at) DESC',
            'oldest'   => 'MIN(p.warehouse_received_at) ASC',
            'category' => 'COALESCE(p.category,\'Tarpaulin\') ASC',
            'brand'    => 'COALESCE(p.brand,\'Esslene\') ASC',
            'gsm'      => 'p.gsm ASC',
            'size'     => 'p.size ASC',
            'color'    => 'p.color ASC',
        ];
        $grpOrder = isset($groupOrderMap[$sort]) ? $groupOrderMap[$sort] : $groupOrderMap['newest'];

        $sql = "
            SELECT
                COALESCE(p.category, 'Tarpaulin') AS category,
                COALESCE(p.brand,    'Esslene')   AS brand,
                p.gsm,
                p.size,
                p.color,
                COUNT(*)                          AS qty,
                MIN(COALESCE(p.warehouse_received_at, p.created_at)) AS first_received,
                MAX(COALESCE(p.warehouse_received_at, p.created_at)) AS last_received
            FROM packets p
            WHERE {$whereSQL}
            GROUP BY
                COALESCE(p.category, 'Tarpaulin'),
                COALESCE(p.brand,    'Esslene'),
                p.gsm, p.size, p.color
            ORDER BY {$grpOrder}
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format dates
        foreach ($rows as &$row) {
            $row['first_received_fmt'] = $row['first_received']
                ? date('d M Y, H:i', strtotime($row['first_received'])) : '—';
            $row['last_received_fmt']  = $row['last_received']
                ? date('d M Y, H:i', strtotime($row['last_received']))  : '—';
            $row['qty'] = (int)$row['qty'];
        }
        unset($row);

        echo json_encode([
            'success'      => true,
            'mode'         => 'summary',
            'total_groups' => $total_groups,
            'page'         => $page,
            'per_page'     => $per_page,
            'total_pages'  => (int)ceil($total_groups / $per_page),
            'rows'         => $rows,
        ]);

    } else {
        // ── DETAIL MODE: individual packets ─────────────────────────
        $countSQL = "SELECT COUNT(*) FROM packets p WHERE {$whereSQL}";
        $stmtCount = $pdo->prepare($countSQL);
        $stmtCount->execute($params);
        $total_packets = (int)$stmtCount->fetchColumn();

        $offset = ($page - 1) * $per_page;

        $sql = "
            SELECT
                p.qr_id,
                COALESCE(p.category, 'Tarpaulin') AS category,
                COALESCE(p.brand,    'Esslene')   AS brand,
                p.gsm,
                p.size,
                p.color,
                p.status,
                p.warehouse_received_at,
                p.created_at
            FROM packets p
            WHERE {$whereSQL}
            ORDER BY {$orderSQL}
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['received_fmt'] = $row['warehouse_received_at']
                ? date('d M Y, H:i', strtotime($row['warehouse_received_at']))
                : ($row['created_at'] ? date('d M Y, H:i', strtotime($row['created_at'])) : '—');
        }
        unset($row);

        echo json_encode([
            'success'       => true,
            'mode'          => 'detail',
            'total_packets' => $total_packets,
            'page'          => $page,
            'per_page'      => $per_page,
            'total_pages'   => (int)ceil($total_packets / $per_page),
            'rows'          => $rows,
        ]);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
