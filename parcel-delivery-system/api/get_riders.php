<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$search = cleanInput($_GET['search'] ?? '');
$status = cleanInput($_GET['status'] ?? '');

$pdo = getDbConnection();

$sql = "SELECT r.*, u.full_name, u.username, u.email, u.phone, u.account_status,
               (SELECT COUNT(*) FROM parcels WHERE rider_id = r.id AND status = 'out_for_delivery') AS active_parcels
        FROM riders r
        JOIN users u ON u.id = r.user_id
        WHERE 1 = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR r.vehicle_plate_number LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($status !== '' && in_array($status, ['online', 'offline'], true)) {
    $sql .= " AND r.availability_status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY u.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riders = $stmt->fetchAll();

foreach ($riders as &$rider) {
    $rider['last_update_human'] = timeAgo($rider['last_location_update']);
}

jsonResponse(['success' => true, 'riders' => $riders]);
