<?php
require_once __DIR__ . '/../config/config.php';

apiRequireRider();
verifyCsrfToken();

$input = json_decode(file_get_contents('php://input'), true);

$latitude  = isset($input['latitude'])  ? (float) $input['latitude']  : null;
$longitude = isset($input['longitude']) ? (float) $input['longitude'] : null;
$accuracy  = isset($input['accuracy'])  ? (float) $input['accuracy']  : null;

if ($latitude === null || $longitude === null || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    jsonResponse(['success' => false, 'message' => 'Invalid coordinates.'], 422);
}

$riderId = currentRiderId();
$pdo = getDbConnection();

// Update the rider's "current position" snapshot.
$stmt = $pdo->prepare(
    'UPDATE riders SET current_latitude = ?, current_longitude = ?, last_location_update = NOW() WHERE id = ?'
);
$stmt->execute([$latitude, $longitude, $riderId]);

// Also append to the history table so admins can replay the route later.
$stmt = $pdo->prepare(
    'INSERT INTO rider_locations (rider_id, latitude, longitude, accuracy) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$riderId, $latitude, $longitude, $accuracy]);

jsonResponse(['success' => true]);
