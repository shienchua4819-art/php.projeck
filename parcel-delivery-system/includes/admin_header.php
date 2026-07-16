<?php
/**
 * Shared admin page shell: <head>, top bar, sidebar nav.
 * Include this after requireAdmin() has already run, and set
 * $pageTitle + $activeNav before including it.
 */
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Admin') ?> - <?= e(APP_NAME) ?></title>
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<script>const APP_BASE_URL = "<?= BASE_URL ?>";</script>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="app-shell">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-mark">PT</div>
            <span><?= e(APP_NAME) ?></span>
        </div>
        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">&#9635;</span> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/parcels.php" class="<?= $activeNav === 'parcels' ? 'active' : '' ?>">
                <span class="nav-icon">&#128230;</span> Parcels
            </a>
            <a href="<?= BASE_URL ?>/admin/riders.php" class="<?= $activeNav === 'riders' ? 'active' : '' ?>">
                <span class="nav-icon">&#127974;</span> Riders
            </a>
            <a href="<?= BASE_URL ?>/admin/tracking.php" class="<?= $activeNav === 'tracking' ? 'active' : '' ?>">
                <span class="nav-icon">&#128205;</span> Live Tracking
            </a>
            <a href="<?= BASE_URL ?>/admin/reports.php" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">
                <span class="nav-icon">&#128202;</span> Reports
            </a>
            <a href="<?= BASE_URL ?>/admin/activity_logs.php" class="<?= $activeNav === 'logs' ? 'active' : '' ?>">
                <span class="nav-icon">&#128220;</span> Activity Logs
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="<?= BASE_URL ?>/logout.php" class="logout-link">&#8629; Log Out</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">&#9776;</button>
            <h1 class="topbar-title"><?= e($pageTitle ?? '') ?></h1>
            <div class="topbar-user">
                <span class="user-name"><?= e($_SESSION['full_name']) ?></span>
                <span class="user-role-tag">Admin</span>
            </div>
        </header>
        <main class="page-content">
