<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$search = cleanInput($_GET['search'] ?? '');
$status = cleanInput($_GET['status'] ?? '');

$pdo = getDbConnection();

$sql = "SELECT p.*, u.full_name AS rider_name
        FROM parcels p
        LEFT JOIN riders r ON r.id = p.rider_id
        LEFT JOIN users u ON u.id = r.user_id
        WHERE 1 = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.tracking_number LIKE ? OR p.receiver_name LIKE ? OR p.receiver_phone LIKE ? OR p.sender_name LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($status !== '' && in_array($status, ['pending', 'out_for_delivery', 'delivered', 'failed'], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.created_at DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$parcels = $stmt->fetchAll();

jsonResponse(['success' => true, 'parcels' => $parcels]);
