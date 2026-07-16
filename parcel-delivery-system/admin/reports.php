<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pageTitle = 'Reports';
$activeNav = 'reports';

$startDate = cleanInput($_GET['start_date'] ?? date('Y-m-01'));
$endDate   = cleanInput($_GET['end_date']   ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate))   $endDate   = date('Y-m-d');

$pdo = getDbConnection();

$stmt = $pdo->prepare(
    "SELECT p.*, u.full_name AS rider_name
     FROM parcels p
     LEFT JOIN riders r ON r.id = p.rider_id
     LEFT JOIN users u ON u.id = r.user_id
     WHERE DATE(p.created_at) BETWEEN ? AND ?
     ORDER BY p.created_at DESC"
);
$stmt->execute([$startDate, $endDate]);
$parcels = $stmt->fetchAll();

$summary = [
    'total'     => count($parcels),
    'delivered' => count(array_filter($parcels, fn($p) => $p['status'] === 'delivered')),
    'failed'    => count(array_filter($parcels, fn($p) => $p['status'] === 'failed')),
    'pending'   => count(array_filter($parcels, fn($p) => $p['status'] === 'pending')),
    'transit'   => count(array_filter($parcels, fn($p) => $p['status'] === 'out_for_delivery')),
    'cod_total' => array_sum(array_column($parcels, 'cod_amount')),
];

// Per-rider breakdown for the same period.
$stmt = $pdo->prepare(
    "SELECT u.full_name,
            COUNT(p.id) AS total_assigned,
            SUM(CASE WHEN p.status = 'delivered' THEN 1 ELSE 0 END) AS delivered,
            SUM(CASE WHEN p.status = 'failed' THEN 1 ELSE 0 END) AS failed
     FROM parcels p
     JOIN riders r ON r.id = p.rider_id
     JOIN users u ON u.id = r.user_id
     WHERE DATE(p.created_at) BETWEEN ? AND ?
     GROUP BY r.id
     ORDER BY delivered DESC"
);
$stmt->execute([$startDate, $endDate]);
$riderBreakdown = $stmt->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<form method="GET" class="table-toolbar">
    <div class="form-row" style="flex:1;">
        <div class="form-group">
            <label>Start Date</label>
            <input type="date" name="start_date" value="<?= e($startDate) ?>">
        </div>
        <div class="form-group">
            <label>End Date</label>
            <input type="date" name="end_date" value="<?= e($endDate) ?>">
        </div>
    </div>
    <button type="submit" class="btn btn-outline">Apply</button>
    <a class="btn btn-accent" href="<?= BASE_URL ?>/admin/export_report.php?start_date=<?= e($startDate) ?>&end_date=<?= e($endDate) ?>">Export CSV</a>
</form>

<div class="stat-grid">
    <div class="stat-card"><div><div class="stat-label">Total Parcels</div><div class="stat-value"><?= $summary['total'] ?></div></div><div class="stat-icon tone-navy">&#128230;</div></div>
    <div class="stat-card"><div><div class="stat-label">Delivered</div><div class="stat-value"><?= $summary['delivered'] ?></div></div><div class="stat-icon tone-green">&#9989;</div></div>
    <div class="stat-card"><div><div class="stat-label">Failed</div><div class="stat-value"><?= $summary['failed'] ?></div></div><div class="stat-icon tone-red">&#10060;</div></div>
    <div class="stat-card"><div><div class="stat-label">Pending / Transit</div><div class="stat-value"><?= $summary['pending'] + $summary['transit'] ?></div></div><div class="stat-icon tone-amber">&#8987;</div></div>
    <div class="stat-card"><div><div class="stat-label">Total COD Collected</div><div class="stat-value" style="font-size:24px;">RM <?= number_format($summary['cod_total'], 2) ?></div></div><div class="stat-icon tone-orange">&#128176;</div></div>
</div>

<div class="dashboard-grid">
    <div class="panel">
        <div class="panel-header"><h3>Parcels in Range (<?= e($startDate) ?> &ndash; <?= e($endDate) ?>)</h3></div>
        <div class="data-table-wrap">
            <table class="data-table">
                <thead><tr><th>Tracking No.</th><th>Receiver</th><th>Rider</th><th>Status</th><th>Created</th></tr></thead>
                <tbody>
                <?php if (empty($parcels)): ?>
                    <tr><td colspan="5" class="table-empty">No parcels in this date range.</td></tr>
                <?php else: foreach ($parcels as $p): $badge = statusBadge($p['status']); ?>
                    <tr>
                        <td><strong><?= e($p['tracking_number']) ?></strong></td>
                        <td><?= e($p['receiver_name']) ?></td>
                        <td><?= $p['rider_name'] ? e($p['rider_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                        <td><span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                        <td class="text-muted"><?= e($p['created_at']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header"><h3>Rider Performance</h3></div>
        <?php if (empty($riderBreakdown)): ?>
            <div class="empty-state">No assigned deliveries in this range.</div>
        <?php else: foreach ($riderBreakdown as $r): ?>
            <div class="rider-mini-row">
                <div class="rider-avatar"><?= strtoupper(substr($r['full_name'], 0, 1)) ?></div>
                <div class="rider-mini-info">
                    <div class="name"><?= e($r['full_name']) ?></div>
                    <div class="meta"><?= (int) $r['delivered'] ?> delivered &middot; <?= (int) $r['failed'] ?> failed &middot; <?= (int) $r['total_assigned'] ?> total</div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
