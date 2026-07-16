<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$riderId = isset($_GET['rider_id']) ? (int) $_GET['rider_id'] : 0;
$date = cleanInput($_GET['date'] ?? date('Y-m-d'));

if ($riderId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    jsonResponse(['success' => false, 'message' => 'Invalid rider or date.'], 422);
}

$pdo = getDbConnection();

$stmt = $pdo->prepare(
    "SELECT latitude, longitude, accuracy, recorded_at
     FROM rider_locations
     WHERE rider_id = ? AND DATE(recorded_at) = ?
     ORDER BY recorded_at ASC"
);
$stmt->execute([$riderId, $date]);
$points = $stmt->fetchAll();

jsonResponse(['success' => true, 'points' => $points]);
