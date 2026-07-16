<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Live Rider Tracking';
$activeNav = 'tracking';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="dashboard-grid">
    <div class="panel" style="padding:0; overflow:hidden;">
        <div class="map-container map-tall" id="liveMap"></div>
    </div>

    <div class="panel">
        <div class="panel-header"><h3>Active Riders</h3></div>
        <div id="liveRidersList"><div class="empty-state">Loading...</div></div>

        <hr style="border:none; border-top:1px solid var(--color-border); margin:18px 0;">

        <div class="panel-header"><h3>Route History</h3></div>
        <div class="form-group">
            <label>Rider</label>
            <select id="routeRiderSelect"><option value="">Select a rider...</option></select>
        </div>
        <div class="form-group">
            <label>Date</label>
            <input type="date" id="routeDate">
        </div>
        <button class="btn btn-outline btn-block" onclick="loadRouteHistory()">Show Route</button>
    </div>
</div>

<?php
$extraScripts = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="' . BASE_URL . '/assets/js/live_tracking.js"></script>';
include __DIR__ . '/../includes/admin_footer.php';
?>
