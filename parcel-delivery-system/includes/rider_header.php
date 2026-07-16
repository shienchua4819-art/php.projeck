<?php
/**
 * Shared rider page shell (mobile-first, bottom nav bar).
 * Include after requireRider() has run; set $pageTitle + $activeNav first.
 */
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Rider') ?> - <?= e(APP_NAME) ?></title>
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<script>
    const LOCATION_UPDATE_INTERVAL = <?= (int) LOCATION_UPDATE_INTERVAL ?>;
    const APP_BASE_URL = "<?= BASE_URL ?>";
</script>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/rider.css">
</head>
<body class="rider-body">
<div class="rider-shell">

    <header class="rider-topbar">
        <div class="rider-topbar-brand">
            <div class="brand-mark small">PT</div>
            <span><?= e(APP_NAME) ?></span>
        </div>
        <div class="rider-status-toggle">
            <span id="statusLabel" class="status-label offline">Offline</span>
            <label class="switch">
                <input type="checkbox" id="statusSwitch">
                <span class="switch-slider"></span>
            </label>
        </div>
    </header>

    <main class="rider-content">
