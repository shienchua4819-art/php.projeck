<?php
require_once __DIR__ . '/../config/config.php';

apiRequireAdmin();
verifyCsrfToken($_POST['csrf_token'] ?? '');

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

$requiredFields = compact('senderName', 'senderPhone', 'senderAddress', 'receiverName', 'receiverPhone', 'receiverAddress');
foreach ($requiredFields as $field) {
    if ($field === '') {
        jsonResponse(['success' => false, 'message' => 'Please fill in all sender and receiver details.'], 422);
    }
}

$pdo = getDbConnection();
$trackingNumber = generateTrackingNumber();
$status = $riderId ? 'out_for_delivery' : 'pending';

$stmt = $pdo->prepare(
    'INSERT INTO parcels
        (tracking_number, sender_name, sender_phone, sender_address,
         receiver_name, receiver_phone, receiver_address, parcel_description,
         weight_kg, cod_amount, rider_id, status, created_by)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $trackingNumber, $senderName, $senderPhone, $senderAddress,
    $receiverName, $receiverPhone, $receiverAddress, $description,
    $weight, $codAmount, $riderId, $status, currentUserId(),
]);

$parcelId = (int) $pdo->lastInsertId();

$pdo->prepare('INSERT INTO parcel_status_history (parcel_id, status, remarks, updated_by) VALUES (?, ?, ?, ?)')
    ->execute([$parcelId, $status, $riderId ? 'Parcel created and assigned to rider' : 'Parcel created', currentUserId()]);

logActivity(currentUserId(), 'parcel_created', 'Created parcel ' . $trackingNumber);

jsonResponse(['success' => true, 'message' => 'Parcel created successfully.', 'tracking_number' => $trackingNumber]);
