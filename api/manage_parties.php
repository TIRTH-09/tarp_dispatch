<?php
// api/manage_parties.php — Create or list parties via AJAX
header('Content-Type: application/json');
require_once '../config/db.php';

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : 'list');

if ($action === 'list') {
    try {
        $stmt = $pdo->query("SELECT * FROM parties ORDER BY party_name ASC");
        $parties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'parties' => $parties]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
} elseif ($action === 'create') {
    $party_name = isset($_POST['party_name']) ? trim($_POST['party_name']) : '';
    $contact_person = isset($_POST['contact_person']) ? trim($_POST['contact_person']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

    if ($party_name === '') {
        echo json_encode(['success' => false, 'message' => 'Party Name is required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO parties (party_name, contact_person, phone) VALUES (?, ?, ?)");
        $stmt->execute([$party_name, $contact_person, $phone]);
        $new_id = $pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'message' => 'Party created successfully.',
            'party' => [
                'id' => $new_id,
                'party_name' => $party_name,
                'contact_person' => $contact_person,
                'phone' => $phone
            ]
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Duplicate entry
            echo json_encode(['success' => false, 'message' => 'Party with this name already exists.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
    exit;
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}
