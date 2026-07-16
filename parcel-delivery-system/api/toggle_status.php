<?php
require_once __DIR__ . '/../config/config.php';

apiRequireRider();
verifyCsrfToken();

$input = json_decode(file_get_contents('php://input'), true);
$status = $input['status'] ?? '';

if (!in_array($status, ['online', 'offline'], true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid status value.'], 422);
}

$riderId = currentRiderId();
$pdo = getDbConnection();

$stmt = $pdo->prepare('UPDATE riders SET availability_status = ? WHERE id = ?');
$stmt->execute([$status, $riderId]);

logActivity(currentUserId(), 'status_toggle', 'Rider went ' . $status);

jsonResponse(['success' => true, 'status' => $status]);
