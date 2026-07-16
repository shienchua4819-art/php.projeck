<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Activity Logs';
$activeNav = 'logs';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="table-toolbar">
    <div class="search-box">
        <input type="search" id="logSearch" placeholder="Search user, action, description...">
    </div>
</div>

<div class="data-table-wrap">
    <table class="data-table">
        <thead>
            <tr><th>User</th><th>Role</th><th>Action</th><th>Description</th><th>IP Address</th><th>When</th></tr>
        </thead>
        <tbody id="logsTableBody">
            <tr><td colspan="6" class="table-empty">Loading logs...</td></tr>
        </tbody>
    </table>
</div>

<?php
$extraScripts = '<script src="' . BASE_URL . '/assets/js/activity_logs.js"></script>';
include __DIR__ . '/../includes/admin_footer.php';
?>
