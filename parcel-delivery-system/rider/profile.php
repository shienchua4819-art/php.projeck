<?php
require_once __DIR__ . '/../config/config.php';
requireRider();

$pdo = getDbConnection();
$stmt = $pdo->prepare(
    "SELECT u.*, r.vehicle_type, r.vehicle_plate_number, r.total_deliveries
     FROM users u JOIN riders r ON r.user_id = u.id
     WHERE u.id = ?"
);
$stmt->execute([currentUserId()]);
$profile = $stmt->fetch();

$pageTitle = 'My Profile';
$activeNav = 'profile';
include __DIR__ . '/../includes/rider_header.php';
?>

<div class="profile-avatar-wrap">
    <?php if (!empty($profile['profile_photo'])): ?>
        <img src="<?= UPLOAD_URL_PROFILE . e($profile['profile_photo']) ?>" class="profile-avatar" alt="Profile photo">
    <?php else: ?>
        <div class="profile-avatar"><?= strtoupper(substr($profile['full_name'], 0, 1)) ?></div>
    <?php endif; ?>
    <h2 style="margin-top:12px;"><?= e($profile['full_name']) ?></h2>
    <p class="text-muted"><?= (int) $profile['total_deliveries'] ?> deliveries completed</p>
</div>

<form id="profileForm" class="panel">
    <div class="form-group">
        <label>Profile Photo</label>
        <input type="file" name="profile_photo" accept="image/*">
    </div>
    <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="full_name" value="<?= e($profile['full_name']) ?>" required>
    </div>
    <div class="form-group">
        <label>Phone Number</label>
        <input type="tel" name="phone" value="<?= e($profile['phone']) ?>">
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Vehicle Type</label>
            <input type="text" name="vehicle_type" value="<?= e($profile['vehicle_type']) ?>" placeholder="Motorcycle / Van / Car">
        </div>
        <div class="form-group">
            <label>Vehicle Plate Number</label>
            <input type="text" name="vehicle_plate_number" value="<?= e($profile['vehicle_plate_number']) ?>">
        </div>
    </div>
    <div class="form-group">
        <label>New Password <span class="text-muted">(leave blank to keep current password)</span></label>
        <input type="password" name="new_password" minlength="8" placeholder="At least 8 characters">
    </div>
    <button type="submit" class="btn btn-primary btn-block" id="profileSubmitBtn">Save Changes</button>
</form>

<div class="panel" style="margin-top:14px;">
    <div class="form-group" style="margin:0;">
        <label>Username</label>
        <p class="mt-0"><?= e($profile['username']) ?></p>
    </div>
    <div class="form-group" style="margin:0;">
        <label>Email</label>
        <p class="mt-0"><?= e($profile['email']) ?></p>
    </div>
</div>

<?php
$extraScripts = '<script src="' . BASE_URL . '/assets/js/rider_profile.js"></script>';
include __DIR__ . '/../includes/rider_footer.php';
?>
