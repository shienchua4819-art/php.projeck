<?php
/**
 * Small reusable helper functions used across the whole app.
 */

/** Escapes a string for safe HTML output. */
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Trims and strips tags from user-supplied text input. */
function cleanInput($value)
{
    return trim(strip_tags($value ?? ''));
}

/** Generates a unique, human-readable parcel tracking number, e.g. PCL-20260708-8341. */
function generateTrackingNumber()
{
    $pdo = getDbConnection();
    do {
        $candidate = 'PCL-' . date('Ymd') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM parcels WHERE tracking_number = ?');
        $stmt->execute([$candidate]);
        $exists = (int) $stmt->fetchColumn() > 0;
    } while ($exists);

    return $candidate;
}

/** Writes a row into activity_logs. Failures here must never break the calling request. */
function logActivity($userId, $action, $description = '')
{
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $description, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Exception $e) {
        error_log('Failed to write activity log: ' . $e->getMessage());
    }
}

/** Human-friendly "time ago" string for timestamps shown in the UI. */
function timeAgo($datetime)
{
    if (empty($datetime)) {
        return 'never';
    }

    $diff = time() - strtotime($datetime);

    if ($diff < 60) {
        return $diff . 's ago';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    }
    return floor($diff / 86400) . 'd ago';
}

/** Maps a parcel status value to a small display label + CSS class. */
function statusBadge($status)
{
    $map = [
        'pending'          => ['label' => 'Pending',          'class' => 'badge-pending'],
        'out_for_delivery' => ['label' => 'Out for Delivery',  'class' => 'badge-transit'],
        'delivered'        => ['label' => 'Delivered',         'class' => 'badge-delivered'],
        'failed'           => ['label' => 'Failed Delivery',   'class' => 'badge-failed'],
    ];
    return $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-pending'];
}

/** Sends a JSON response and terminates the script. */
function jsonResponse($data, $statusCode = 200)
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Validates and moves an uploaded image file, returning its stored
 * relative filename. Returns null (and sets $error) on failure.
 */
function handleImageUpload($fileField, $destinationDir, &$error)
{
    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'No file was uploaded.';
        return null;
    }

    $file = $_FILES[$fileField];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload failed (error code ' . $file['error'] . ').';
        return null;
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = 'File is too large. Maximum size is 5MB.';
        return null;
    }

    $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        $error = 'Only JPG, PNG or WEBP images are allowed.';
        return null;
    }

    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0755, true);
    }

    $filename = uniqid('img_', true) . '.' . $allowedMime[$mime];
    $destination = rtrim($destinationDir, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $error = 'Could not save the uploaded file.';
        return null;
    }

    return $filename;
}
