<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();

$input = json_decode(file_get_contents('php://input'), true);
verifyCsrfToken($input['csrf_token'] ?? '');

$parcelId = isset($input['parcel_id']) ? (int) $input['parcel_id'] : 0;
if ($parcelId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid parcel.'], 422);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT tracking_number FROM parcels WHERE id = ?');
$stmt->execute([$parcelId]);
$parcel = $stmt->fetch();

if (!$parcel) {
    jsonResponse(['success' => false, 'message' => 'Parcel not found.'], 404);
}

$pdo->prepare('DELETE FROM parcels WHERE id = ?')->execute([$parcelId]);

logActivity(currentUserId(), 'parcel_deleted', 'Deleted parcel ' . $parcel['tracking_number']);

jsonResponse(['success' => true, 'message' => 'Parcel deleted.']);
