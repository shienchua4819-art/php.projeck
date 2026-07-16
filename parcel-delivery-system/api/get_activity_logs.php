<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$search = cleanInput($_GET['search'] ?? '');

$pdo = getDbConnection();

$sql = "SELECT l.*, u.full_name, u.role
        FROM activity_logs l
        LEFT JOIN users u ON u.id = l.user_id
        WHERE 1 = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR l.action LIKE ? OR l.description LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}

$sql .= " ORDER BY l.created_at DESC LIMIT 300";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

foreach ($logs as &$log) {
    $log['time_human'] = timeAgo($log['created_at']);
}

jsonResponse(['success' => true, 'logs' => $logs]);
