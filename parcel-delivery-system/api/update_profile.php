<?php
require_once __DIR__ . '/../config/config.php';

apiRequireRider();
verifyCsrfToken($_POST['csrf_token'] ?? '');

$fullName    = cleanInput($_POST['full_name'] ?? '');
$phone       = cleanInput($_POST['phone'] ?? '');
$vehicleType = cleanInput($_POST['vehicle_type'] ?? '');
$vehiclePlate= cleanInput($_POST['vehicle_plate_number'] ?? '');
$newPassword = $_POST['new_password'] ?? '';

if ($fullName === '') {
    jsonResponse(['success' => false, 'message' => 'Full name is required.'], 422);
}

$pdo = getDbConnection();
$userId = currentUserId();
$riderId = currentRiderId();

$pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
    ->execute([$fullName, $phone, $userId]);

$pdo->prepare('UPDATE riders SET vehicle_type = ?, vehicle_plate_number = ? WHERE id = ?')
    ->execute([$vehicleType, $vehiclePlate, $riderId]);

if (!empty($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $uploadError = '';
    $filename = handleImageUpload('profile_photo', UPLOAD_DIR_PROFILE, $uploadError);
    if ($filename === null) {
        jsonResponse(['success' => false, 'message' => $uploadError], 422);
    }
    $pdo->prepare('UPDATE users SET profile_photo = ? WHERE id = ?')->execute([$filename, $userId]);
}

if ($newPassword !== '') {
    if (strlen($newPassword) < 8) {
        jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters.'], 422);
    }
    $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hashed, $userId]);
}

$_SESSION['full_name'] = $fullName;

logActivity($userId, 'profile_updated', 'Rider updated their profile');

jsonResponse(['success' => true, 'message' => 'Profile updated successfully.']);
