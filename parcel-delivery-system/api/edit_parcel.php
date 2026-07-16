<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();
verifyCsrfToken($_POST['csrf_token'] ?? '');

$parcelId = isset($_POST['parcel_id']) ? (int) $_POST['parcel_id'] : 0;
if ($parcelId <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid parcel.'], 422);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('SELECT * FROM parcels WHERE id = ?');
$stmt->execute([$parcelId]);
$existing = $stmt->fetch();

if (!$existing) {
    jsonResponse(['success' => false, 'message' => 'Parcel not found.'], 404);
}

$senderName      = cleanInput($_POST['sender_name'] ?? '');
$senderPhone     = cleanInput($_POST['sender_phone'] ?? '');
$senderAddress   = cleanInput($_POST['sender_address'] ?? '');
$receiverName    = cleanInput($_POST['receiver_name'] ?? '');
$receiverPhone   = cleanInput($_POST['receiver_phone'] ?? '');
$receiverAddress = cleanInput($_POST['receiver_address'] ?? '');
$description     = cleanInput($_POST['parcel_description'] ?? '');
$weight          = isset($_POST['weight_kg']) && $_POST['weight_kg'] !== '' ? (float) $_POST['weight_kg'] : null;
$codAmount       = isset($_POST['cod_amount']) && $_POST['cod_amount'] !== '' ? (float) $_POST['cod_amount'] : 0;
$riderId         = isset($_POST['rider_id']) && $_POST['rider_id'] !== '' ? (int) $_POST['rider_id'] : null;

$stmt = $pdo->prepare(
    'UPDATE parcels SET
        sender_name = ?, sender_phone = ?, sender_address = ?,
        receiver_name = ?, receiver_phone = ?, receiver_address = ?,
        parcel_description = ?, weight_kg = ?, cod_amount = ?, rider_id = ?
     WHERE id = ?'
);
$stmt->execute([
    $senderName, $senderPhone, $senderAddress,
    $receiverName, $receiverPhone, $receiverAddress,
    $description, $weight, $codAmount, $riderId, $parcelId,
]);

// If a rider was newly assigned to a still-pending parcel, move it to out_for_delivery.
if ($riderId && $existing['status'] === 'pending' && !$existing['rider_id']) {
    $pdo->prepare("UPDATE parcels SET status = 'out_for_delivery' WHERE id = ?")->execute([$parcelId]);
    $pdo->prepare('INSERT INTO parcel_status_history (parcel_id, status, remarks, updated_by) VALUES (?, ?, ?, ?)')
        ->execute([$parcelId, 'out_for_delivery', 'Rider assigned by admin', currentUserId()]);
}

logActivity(currentUserId(), 'parcel_updated', 'Updated parcel ' . $existing['tracking_number']);

jsonResponse(['success' => true, 'message' => 'Parcel updated successfully.']);
