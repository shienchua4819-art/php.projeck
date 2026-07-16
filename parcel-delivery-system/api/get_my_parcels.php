<?php
require_once __DIR__ . '/../config/config.php';

apiRequireRider();

$riderId = currentRiderId();
$filter  = cleanInput($_GET['filter'] ?? 'active'); // active | history

$pdo = getDbConnection();

if ($filter === 'history') {
    $sql = "SELECT * FROM parcels WHERE rider_id = ? AND status IN ('delivered', 'failed') ORDER BY updated_at DESC LIMIT 100";
} else {
    $sql = "SELECT * FROM parcels WHERE rider_id = ? AND status IN ('pending', 'out_for_delivery') ORDER BY created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute([$riderId]);
$parcels = $stmt->fetchAll();

jsonResponse(['success' => true, 'parcels' => $parcels]);
