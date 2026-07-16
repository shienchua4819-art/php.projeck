<?php
require_once __DIR__ . '/../config/config.php';
requireRider();

$pageTitle = 'Delivery History';
$activeNav = 'history';
include __DIR__ . '/../includes/rider_header.php';
?>

<h2 style="font-size:18px; margin-bottom:14px;">Completed Deliveries</h2>
<div id="historyList">
    <div class="empty-state">Loading history...</div>
</div>

<?php
$extraScripts = '<script src="' . BASE_URL . '/assets/js/rider_history.js"></script>';
include __DIR__ . '/../includes/rider_footer.php';
?>
