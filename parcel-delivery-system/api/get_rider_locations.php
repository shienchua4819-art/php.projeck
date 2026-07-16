<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$pdo = getDbConnection();

$riders = $pdo->query(
    "SELECT r.id, u.full_name, r.availability_status, r.current_latitude, r.current_longitude,
            r.last_location_update, r.vehicle_type, r.vehicle_plate_number,
            (SELECT COUNT(*) FROM parcels WHERE rider_id = r.id AND status = 'out_for_delivery') AS active_parcels
     FROM riders r
     JOIN users u ON u.id = r.user_id
     WHERE r.current_latitude IS NOT NULL AND r.current_longitude IS NOT NULL
     ORDER BY r.availability_status DESC"
)->fetchAll();

foreach ($riders as &$rider) {
    $rider['last_update_human'] = timeAgo($rider['last_location_update']);
}

jsonResponse(['success' => true, 'riders' => $riders]);
