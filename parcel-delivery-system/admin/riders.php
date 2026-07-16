<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Riders';
$activeNav = 'riders';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="table-toolbar">
    <div class="search-box">
        <input type="search" id="riderSearch" placeholder="Search name, phone, plate number...">
    </div>
    <div class="filter-pills" id="riderStatusFilters">
        <button class="filter-pill active" data-status="">All</button>
        <button class="filter-pill" data-status="online">Online</button>
        <button class="filter-pill" data-status="offline">Offline</button>
    </div>
</div>

<div class="data-table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Rider</th>
                <th>Contact</th>
                <th>Vehicle</th>
                <th>Status</th>
                <th>Active Parcels</th>
                <th>Deliveries Done</th>
                <th>Last GPS Update</th>
            </tr>
        </thead>
        <tbody id="ridersTableBody">
            <tr><td colspan="7" class="table-empty">Loading riders...</td></tr>
        </tbody>
    </table>
</div>

<?php
$extraScripts = '<script src="' . BASE_URL . '/assets/js/riders.js"></script>';
include __DIR__ . '/../includes/admin_footer.php';
?>
