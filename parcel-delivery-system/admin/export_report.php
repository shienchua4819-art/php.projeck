<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$startDate = cleanInput($_GET['start_date'] ?? date('Y-m-01'));
$endDate   = cleanInput($_GET['end_date']   ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate))   $endDate   = date('Y-m-d');

$pdo = getDbConnection();
$stmt = $pdo->prepare(
    "SELECT p.tracking_number, p.sender_name, p.receiver_name, p.receiver_phone, p.receiver_address,
            p.status, p.cod_amount, u.full_name AS rider_name, p.created_at, p.updated_at
     FROM parcels p
     LEFT JOIN riders r ON r.id = p.rider_id
     LEFT JOIN users u ON u.id = r.user_id
     WHERE DATE(p.created_at) BETWEEN ? AND ?
     ORDER BY p.created_at DESC"
);
$stmt->execute([$startDate, $endDate]);
$rows = $stmt->fetchAll();

logActivity(currentUserId(), 'report_exported', "Exported report {$startDate} to {$endDate}");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="parcel_report_' . $startDate . '_to_' . $endDate . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Tracking Number', 'Sender', 'Receiver', 'Receiver Phone', 'Receiver Address', 'Status', 'COD Amount', 'Rider', 'Created At', 'Updated At']);

foreach ($rows as $row) {
    fputcsv($output, [
        $row['tracking_number'], $row['sender_name'], $row['receiver_name'], $row['receiver_phone'],
        $row['receiver_address'], $row['status'], $row['cod_amount'], $row['rider_name'] ?? 'Unassigned',
        $row['created_at'], $row['updated_at'],
    ]);
}

fclose($output);
exit;
