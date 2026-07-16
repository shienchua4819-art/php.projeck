<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirectTo(currentUserRole() === 'admin' ? 'admin/dashboard.php' : 'rider/dashboard.php');
}

redirectTo('login.php');
