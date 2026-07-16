<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$pdo = getDbConnection();

$stats = [
    'total_riders'    => (int) $pdo->query("SELECT COUNT(*) FROM riders")->fetchColumn(),
    'online_riders'   => (int) $pdo->query("SELECT COUNT(*) FROM riders WHERE availability_status = 'online'")->fetchColumn(),
    'offline_riders'  => (int) $pdo->query("SELECT COUNT(*) FROM riders WHERE availability_status = 'offline'")->fetchColumn(),
    'total_parcels'   => (int) $pdo->query("SELECT COUNT(*) FROM parcels")->fetchColumn(),
    'pending_parcels' => (int) $pdo->query("SELECT COUNT(*) FROM parcels WHERE status = 'pending'")->fetchColumn(),
    'transit_parcels' => (int) $pdo->query("SELECT COUNT(*) FROM parcels WHERE status = 'out_for_delivery'")->fetchColumn(),
    'delivered_parcels'=> (int) $pdo->query("SELECT COUNT(*) FROM parcels WHERE status = 'delivered'")->fetchColumn(),
    'failed_parcels'  => (int) $pdo->query("SELECT COUNT(*) FROM parcels WHERE status = 'failed'")->fetchColumn(),
];

// Riders currently online, for the "live now" sidebar panel.
$onlineRiders = $pdo->query(
    "SELECT r.id, u.full_name, r.current_latitude, r.current_longitude, r.last_location_update
     FROM riders r JOIN users u ON u.id = r.user_id
     WHERE r.availability_status = 'online'
     ORDER BY r.last_location_update DESC
     LIMIT 8"
)->fetchAll();

foreach ($onlineRiders as &$rider) {
    $rider['last_update_human'] = timeAgo($rider['last_location_update']);
}

// Latest 6 parcel activity entries for the recent-activity panel.
$recentParcels = $pdo->query(
    "SELECT p.tracking_number, p.status, p.updated_at, u.full_name AS rider_name
     FROM parcels p
     LEFT JOIN riders r ON r.id = p.rider_id
     LEFT JOIN users u ON u.id = r.user_id
     ORDER BY p.updated_at DESC
     LIMIT 6"
)->fetchAll();

jsonResponse([
    'success' => true,
    'stats' => $stats,
    'online_riders' => $onlineRiders,
    'recent_parcels' => $recentParcels,
]);
