<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Audit.php';

$officer = Auth::requireOfficer('backup');
$type = $_GET['type'] ?? 'csv';

$pdo = Database::pdo();
Audit::log('officer', (int)$officer['id'], $officer['full_name'], 'export_backup', 'system', $type);

if ($type === 'sqlite' && file_exists(DB_PATH)) {
    if (!is_dir(BACKUP_PATH)) {
        mkdir(BACKUP_PATH, 0775, true);
    }
    $snapshotName = 'gidaonline_backup_' . date('Ymd_His') . '.sqlite';
    $snapshotPath = BACKUP_PATH . '/' . $snapshotName;
    // Use SQLite VACUUM INTO for an atomic consistent backup
    $pdo->exec("VACUUM INTO " . $pdo->quote($snapshotPath));

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $snapshotName . '"');
    header('Content-Length: ' . filesize($snapshotPath));
    readfile($snapshotPath);
    exit;
}

// Default: CSV report of tenancy registrations
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="kshra_tenancy_report_' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Tracking ID', 'Status', 'Payment Status', 'Payment Ref', 'Annual Rent', 'Filing Fee', 'Tenant Name', 'NIN', 'Property Code', 'Neighborhood', 'Submitted At']);
$rows = $pdo->query(
    'SELECT a.tracking_id, a.status, a.payment_status, a.payment_reference, a.annual_rent, a.registration_fee,
            a.tenant_full_name, a.tenant_nin, p.registry_code, p.neighborhood, a.submitted_at
     FROM tenancy_applications a JOIN properties p ON p.id = a.property_id ORDER BY a.created_at DESC'
)->fetchAll();
foreach ($rows as $r) {
    fputcsv($out, array_values($r));
}
fclose($out);
exit;
