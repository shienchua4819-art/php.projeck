<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    logActivity(currentUserId(), 'logout', 'User logged out');

    // If a rider logs out, mark them offline so admin dashboard stays accurate.
    if (currentUserRole() === 'rider' && currentRiderId()) {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("UPDATE riders SET availability_status = 'offline' WHERE id = ?");
        $stmt->execute([currentRiderId()]);
    }
}

$_SESSION = [];
session_destroy();

redirectTo('login.php');
