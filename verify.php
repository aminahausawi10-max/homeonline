<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Helpers.php';

$trackingId = strtoupper(trim((string)($_GET['id'] ?? '')));
$hashParam = trim((string)($_GET['h'] ?? ''));
$pdo = Database::pdo();
$record = null;
$isApproved = false;
$hashValid = null;

if ($trackingId !== '') {
    $stmt = $pdo->prepare(
        'SELECT a.tracking_id, a.status AS application_status, a.payment_status, a.tenant_full_name,
                a.tenancy_start_date, a.tenancy_duration_months, a.submitted_at,
                p.registry_code, p.title AS property_title, p.neighborhood,
                c.certificate_number, c.status AS cert_status, c.issued_at, c.revocation_reason, c.qr_verification_hash,
                o.full_name AS officer_name, o.designation AS officer_designation
         FROM tenancy_applications a
         JOIN properties p ON p.id = a.property_id
         LEFT JOIN certificates c ON c.application_id = a.id
         LEFT JOIN officers o ON o.id = COALESCE(c.issued_by_officer_id, a.reviewed_by_officer_id)
         WHERE UPPER(a.tracking_id) = ?
         LIMIT 1'
    );
    $stmt->execute([$trackingId]);
    $record = $stmt->fetch();

    if ($record) {
        $isApproved = ($record['application_status'] === 'approved' && ($record['cert_status'] ?? '') === 'active' && !empty($record['officer_name']));
        if ($hashParam !== '' && !empty($record['qr_verification_hash'])) {
            $hashValid = hash_equals(substr((string)$record['qr_verification_hash'], 0, 12), $hashParam);
        }
    }
}

$pageTitle = 'Verify Tenancy Certificate — GidaOnline KSHRA';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">Database-Backed QR &amp; Registry Endpoint</span>
    <h1>Verify a Tenancy Registration Certificate</h1>
    <p style="color:#D7E1EC;max-width:720px;margin-bottom:0;">
      Confirm whether a GidaOnline tenancy certificate is officially registered and authorised by the <?= e(AUTHORITY_NAME) ?>.
    </p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:780px;">
    <div class="panel" style="margin-bottom:24px;">
      <form method="get" action="/verify.php" style="display:flex;gap:10px;flex-wrap:wrap;">
        <label for="verify-id" class="skip-link">Tracking ID</label>
        <input type="text" id="verify-id" name="id" class="form-control" style="flex:1;min-width:220px;" value="<?= e($trackingId) ?>" placeholder="Enter Tracking ID e.g. STHR-2026-4410" required>
        <button type="submit" class="btn btn-primary">Verify Record</button>
      </form>
      <div class="form-hint" style="margin-top:8px;">
        JSON API endpoint: <code>/api/verify.php?id=<?= e($trackingId ?: 'STHR-2026-4410') ?></code>
      </div>
    </div>

    <?php if ($trackingId !== ''): ?>
      <?php if (!$record): ?>
        <div class="alert alert-danger">
          <strong>Record Not Found:</strong> No tenancy registration exists in the KSHRA database for <strong><?= e($trackingId) ?></strong>.
        </div>
      <?php else: ?>
        <div class="panel">
          <?php if ($isApproved): ?>
            <div class="alert alert-success">
              <strong>OFFICIALLY APPROVED CERTIFICATE:</strong> This tenancy registration is active, payment-verified, and authorised by an accredited KSHRA Officer.
            </div>
          <?php elseif (($record['cert_status'] ?? '') === 'revoked' || $record['application_status'] === 'revoked'): ?>
            <div class="alert alert-danger">
              <strong>CERTIFICATE REVOKED:</strong> This record has been revoked (<?= e($record['revocation_reason'] ?: 'Authority action') ?>).
            </div>
          <?php else: ?>
            <div class="alert alert-warning">
              <strong>NOT OFFICIALLY APPROVED:</strong> Current application status is <strong><?= e(ucwords(str_replace('_', ' ', $record['application_status']))) ?></strong>. This record does not hold government-issued approval yet.
            </div>
          <?php endif; ?>

          <?php if ($hashValid === false): ?>
            <div class="alert alert-danger">
              <strong>QR Signature Mismatch:</strong> The verification hash in the scanned URL does not match the database signature.
            </div>
          <?php endif; ?>

          <table class="data-table">
            <tbody>
              <tr><td><strong>Tracking ID</strong></td><td><?= e($record['tracking_id']) ?></td></tr>
              <tr><td><strong>Certificate Number</strong></td><td><?= e($record['certificate_number'] ?: 'Pending') ?></td></tr>
              <tr><td><strong>Masked Tenant Name</strong></td><td><?= e($record['tenant_full_name'] ? mask_name($record['tenant_full_name']) : 'Draft') ?></td></tr>
              <tr><td><strong>Property</strong></td><td><?= e($record['property_title']) ?> (<?= e($record['registry_code']) ?>)</td></tr>
              <tr><td><strong>Neighborhood</strong></td><td><?= e($record['neighborhood']) ?></td></tr>
              <tr><td><strong>Payment Verification</strong></td><td><?= e(ucwords(str_replace('_', ' ', $record['payment_status']))) ?></td></tr>
              <tr><td><strong>Issued / Authorised Date</strong></td><td><?= e($record['issued_at'] ?: 'Pending Approval') ?></td></tr>
              <tr><td><strong>Authorising Officer</strong></td><td><?= $isApproved ? e($record['officer_name'] . ' — ' . $record['officer_designation']) : 'Awaiting KSHRA Registrar' ?></td></tr>
            </tbody>
          </table>

          <div style="margin-top:16px;">
            <a href="/certificate.php?id=<?= e($record['tracking_id']) ?>" class="btn btn-navy btn-sm">View Printable Certificate</a>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
