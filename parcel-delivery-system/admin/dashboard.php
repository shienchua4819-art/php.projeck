<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="stat-grid" id="statGrid">
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Riders</div>
            <div class="stat-value" id="statTotalRiders">-</div>
        </div>
        <div class="stat-icon tone-navy">&#127974;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Online Riders</div>
            <div class="stat-value" id="statOnlineRiders">-</div>
        </div>
        <div class="stat-icon tone-green">&#128994;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Offline Riders</div>
            <div class="stat-value" id="statOfflineRiders">-</div>
        </div>
        <div class="stat-icon tone-blue">&#9898;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Parcels</div>
            <div class="stat-value" id="statTotalParcels">-</div>
        </div>
        <div class="stat-icon tone-orange">&#128230;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Pending Parcels</div>
            <div class="stat-value" id="statPendingParcels">-</div>
        </div>
        <div class="stat-icon tone-amber">&#8987;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Delivered Parcels</div>
            <div class="stat-value" id="statDeliveredParcels">-</div>
        </div>
        <div class="stat-icon tone-green">&#9989;</div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="panel">
        <div class="panel-header">
            <h3>Live Rider Map</h3>
            <a href="<?= BASE_URL ?>/admin/tracking.php">Full screen &rarr;</a>
        </div>
        <div class="map-container" id="dashboardMap"></div>
        <div class="map-legend">
            <span><span class="status-dot online"></span> Online rider</span>
            <span><span class="status-dot offline"></span> Offline rider</span>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3>Riders Online Now</h3>
            <a href="<?= BASE_URL ?>/admin/riders.php">View all &rarr;</a>
        </div>
        <div id="onlineRidersList">
            <div class="empty-state">Loading...</div>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:20px;">
    <div class="panel-header">
        <h3>Recent Parcel Activity</h3>
        <a href="<?= BASE_URL ?>/admin/parcels.php">View all parcels &rarr;</a>
    </div>
    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Tracking No.</th><th>Rider</th><th>Status</th><th>Last Updated</th></tr>
            </thead>
            <tbody id="recentParcelsBody">
                <tr><td colspan="4" class="table-empty">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php
$extraScripts = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="' . BASE_URL . '/assets/js/dashboard.js"></script>';
include __DIR__ . '/../includes/admin_footer.php';
?>
