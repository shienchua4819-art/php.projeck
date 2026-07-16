<?php
require_once __DIR__ . '/../config/config.php';

apiRequireRider();
verifyCsrfToken($_POST['csrf_token'] ?? '');

$parcelId = isset($_POST['parcel_id']) ? (int) $_POST['parcel_id'] : 0;
$status   = $_POST['status'] ?? '';
$remarks  = cleanInput($_POST['remarks'] ?? '');

$allowedStatuses = ['pending', 'out_for_delivery', 'delivered', 'failed'];
if ($parcelId <= 0 || !in_array($status, $allowedStatuses, true)) {
    jsonResponse(['success' => false, 'message' => 'Invalid request.'], 422);
}

$pdo = getDbConnection();
$riderId = currentRiderId();

// Make sure this parcel actually belongs to the logged-in rider.
$stmt = $pdo->prepare('SELECT * FROM parcels WHERE id = ? AND rider_id = ? LIMIT 1');
$stmt->execute([$parcelId, $riderId]);
$parcel = $stmt->fetch();

if (!$parcel) {
    jsonResponse(['success' => false, 'message' => 'Parcel not found or not assigned to you.'], 404);
}

// Delivered / Failed must be backed by a proof photo and a remark.
if (in_array($status, ['delivered', 'failed'], true)) {
    if (empty($_FILES['proof_photo']) || $_FILES['proof_photo']['error'] === UPLOAD_ERR_NO_FILE) {
        jsonResponse(['success' => false, 'message' => 'A proof photo is required for this status.'], 422);
    }
    if ($remarks === '') {
        jsonResponse(['success' => false, 'message' => 'Please add a delivery remark.'], 422);
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('UPDATE parcels SET status = ? WHERE id = ?');
    $stmt->execute([$status, $parcelId]);

    $stmt = $pdo->prepare(
        'INSERT INTO parcel_status_history (parcel_id, status, remarks, updated_by) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$parcelId, $status, $remarks !== '' ? $remarks : null, currentUserId()]);

    if (!empty($_FILES['proof_photo']) && $_FILES['proof_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadError = '';
        $filename = handleImageUpload('proof_photo', UPLOAD_DIR_PHOTOS, $uploadError);

        if ($filename === null) {
            throw new Exception($uploadError);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO delivery_photos (parcel_id, rider_id, photo_path, remarks) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$parcelId, $riderId, $filename, $remarks !== '' ? $remarks : null]);
    }

    if ($status === 'delivered') {
        $pdo->prepare('UPDATE riders SET total_deliveries = total_deliveries + 1 WHERE id = ?')->execute([$riderId]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
}

logActivity(currentUserId(), 'parcel_status_update', 'Parcel ' . $parcel['tracking_number'] . ' set to ' . $status);

jsonResponse(['success' => true, 'message' => 'Parcel status updated.']);
