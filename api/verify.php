<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Helpers.php';

$trackingId = strtoupper(trim((string)($_GET['id'] ?? $_GET['tracking_id'] ?? '')));
if ($trackingId === '') {
    json_response(['ok' => false, 'error' => 'Tracking ID is required.'], 400);
}

$pdo = Database::pdo();
$stmt = $pdo->prepare(
    'SELECT a.tracking_id, a.status AS application_status, a.payment_status, a.tenant_full_name,
            a.tenancy_start_date, a.tenancy_duration_months, a.reviewed_at,
            p.registry_code, p.title AS property_title, p.neighborhood,
            c.certificate_number, c.status AS certificate_status, c.issued_at, c.revocation_reason,
            o.full_name AS officer_name, o.designation AS officer_designation
     FROM tenancy_applications a
     JOIN properties p ON p.id = a.property_id
     LEFT JOIN certificates c ON c.application_id = a.id
     LEFT JOIN officers o ON o.id = COALESCE(c.issued_by_officer_id, a.reviewed_by_officer_id)
     WHERE UPPER(a.tracking_id) = ?
     LIMIT 1'
);
$stmt->execute([$trackingId]);
$row = $stmt->fetch();

if (!$row) {
    json_response(['ok' => false, 'found' => false, 'error' => 'No registration record found for ' . $trackingId], 404);
}

$officiallyApproved = ($row['application_status'] === 'approved' && $row['certificate_status'] === 'active' && !empty($row['officer_name']));

json_response([
    'ok'                  => true,
    'found'               => true,
    'officially_approved' => $officiallyApproved,
    'record'              => [
        'tracking_id'         => $row['tracking_id'],
        'certificate_number'  => $row['certificate_number'],
        'application_status'  => $row['application_status'],
        'certificate_status'  => $row['certificate_status'] ?: 'pending',
        'payment_status'      => $row['payment_status'],
        'tenant_masked_name'  => $row['tenant_full_name'] ? mask_name($row['tenant_full_name']) : 'Draft Applicant',
        'property_code'       => $row['registry_code'],
        'property_title'      => $row['property_title'],
        'neighborhood'        => $row['neighborhood'],
        'tenancy_start_date'  => $row['tenancy_start_date'],
        'duration_months'     => (int)$row['tenancy_duration_months'],
        'issued_at'           => $row['issued_at'],
        'issuing_authority'   => $officiallyApproved ? ($row['officer_name'] . ' — ' . $row['officer_designation']) : 'Awaiting KSHRA Officer Authorization',
        'revocation_reason'   => $row['revocation_reason'],
    ],
]);
