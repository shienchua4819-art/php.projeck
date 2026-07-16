<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$parcelId = isset($_GET['parcel_id']) ? (int) $_GET['parcel_id'] : 0;
if ($parcelId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid parcel.'], 422);
}

$pdo = getDbConnection();

$stmt = $pdo->prepare(
    "SELECT p.*, u.full_name AS rider_name, u.phone AS rider_phone
     FROM parcels p
     LEFT JOIN riders r ON r.id = p.rider_id
     LEFT JOIN users u ON u.id = r.user_id
     WHERE p.id = ?"
);
$stmt->execute([$parcelId]);
$parcel = $stmt->fetch();

if (!$parcel) {
    jsonResponse(['success' => false, 'message' => 'Parcel not found.'], 404);
}

$stmt = $pdo->prepare(
    "SELECT h.*, u.full_name AS updated_by_name
     FROM parcel_status_history h
     LEFT JOIN users u ON u.id = h.updated_by
     WHERE h.parcel_id = ?
     ORDER BY h.created_at ASC"
);
$stmt->execute([$parcelId]);
$history = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM delivery_photos WHERE parcel_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$parcelId]);
$photos = $stmt->fetchAll();
foreach ($photos as &$photo) {
    $photo['photo_url'] = UPLOAD_URL_PHOTOS . $photo['photo_path'];
}

jsonResponse(['success' => true, 'parcel' => $parcel, 'history' => $history, 'photos' => $photos]);
