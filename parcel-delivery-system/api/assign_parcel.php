<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$input = json_decode(file_get_contents('php://input'), true);
verifyCsrfToken($input['csrf_token'] ?? '');

$parcelId = isset($input['parcel_id']) ? (int) $input['parcel_id'] : 0;
$riderId  = isset($input['rider_id']) ? (int) $input['rider_id'] : 0;

if ($parcelId <= 0 || $riderId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid parcel or rider.'], 422);
}

$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT tracking_number, status FROM parcels WHERE id = ?');
$stmt->execute([$parcelId]);
$parcel = $stmt->fetch();
if (!$parcel) {
    jsonResponse(['success' => false, 'message' => 'Parcel not found.'], 404);
}

$stmt = $pdo->prepare('SELECT id FROM riders WHERE id = ?');
$stmt->execute([$riderId]);
if (!$stmt->fetch()) {
    jsonResponse(['success' => false, 'message' => 'Rider not found.'], 404);
}

$newStatus = $parcel['status'] === 'pending' ? 'out_for_delivery' : $parcel['status'];

$pdo->prepare('UPDATE parcels SET rider_id = ?, status = ? WHERE id = ?')
    ->execute([$riderId, $newStatus, $parcelId]);

$pdo->prepare('INSERT INTO parcel_status_history (parcel_id, status, remarks, updated_by) VALUES (?, ?, ?, ?)')
    ->execute([$parcelId, $newStatus, 'Rider assigned by admin', currentUserId()]);

logActivity(currentUserId(), 'parcel_assigned', 'Assigned parcel ' . $parcel['tracking_number'] . ' to rider #' . $riderId);

jsonResponse(['success' => true, 'message' => 'Rider assigned to parcel.']);
