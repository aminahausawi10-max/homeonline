<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Helpers.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/QrCode.php';

$trackingId = strtoupper(trim((string)($_GET['id'] ?? '')));
$pdo = Database::pdo();
$officer = Auth::officer();

$row = null;
if ($trackingId !== '') {
    $stmt = $pdo->prepare(
        'SELECT a.*, p.registry_code, p.title AS property_title, p.neighborhood, p.street_address, p.property_type,
                l.full_name AS landlord_name,
                c.certificate_number, c.status AS cert_status, c.issued_at, c.revoked_at, c.revocation_reason, c.qr_verification_hash,
                o.full_name AS officer_name, o.designation AS officer_designation
         FROM tenancy_applications a
         JOIN properties p ON p.id = a.property_id
         JOIN landlords l ON l.id = p.landlord_id
         LEFT JOIN certificates c ON c.application_id = a.id
         LEFT JOIN officers o ON o.id = COALESCE(c.issued_by_officer_id, a.reviewed_by_officer_id)
         WHERE UPPER(a.tracking_id) = ?
         LIMIT 1'
    );
    $stmt->execute([$trackingId]);
    $row = $stmt->fetch();
}

$pageTitle = ($row ? $row['tracking_id'] . ' — ' : '') . 'Tenancy Registration Certificate — GidaOnline';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm">
  <div class="container">
    <?php if (!$row): ?>
      <div class="panel" style="max-width:680px;margin:0 auto;">
        <h1>Certificate Record Lookup</h1>
        <p class="text-muted">Enter a valid GidaOnline Tracking ID (e.g. <code>STHR-2026-4410</code>) to view or print its registration certificate.</p>
        <form method="get" action="/certificate.php" style="display:flex;gap:10px;flex-wrap:wrap;">
          <input type="text" name="id" class="form-control" style="flex:1;min-width:220px;" placeholder="e.g. STHR-2026-4410" required>
          <button type="submit" class="btn btn-navy">Open Certificate</button>
        </form>
      </div>
    <?php else: ?>
      <?php
        $isApproved = ($row['status'] === 'approved' && ($row['cert_status'] ?? '') === 'active' && !empty($row['officer_name']));
        $isRevoked = ($row['status'] === 'revoked' || ($row['cert_status'] ?? '') === 'revoked');
        $verifyUrl = app_base_url() . '/verify.php?id=' . urlencode($row['tracking_id']) . '&h=' . substr((string)($row['qr_verification_hash'] ?? ''), 0, 12);
        $qrSvg = QrCode::svg($verifyUrl, 150, '#142B45');
        $displayName = $officer ? (string)$row['tenant_full_name'] : mask_name((string)($row['tenant_full_name'] ?: 'Draft Applicant'));
      ?>

      <div class="no-print" style="max-width:880px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div style="display:flex;gap:8px;">
          <a href="/track.php?tracking_id=<?= e($row['tracking_id']) ?>" class="btn btn-outline btn-sm">Back to Tracking</a>
          <a href="/verify.php?id=<?= e($row['tracking_id']) ?>" class="btn btn-outline btn-sm">Open Public Verification Page</a>
        </div>
        <button type="button" class="btn btn-navy btn-sm" onclick="window.print()">Print / Save as PDF</button>
      </div>

      <?php if ($isRevoked): ?>
        <div class="alert alert-danger" style="max-width:880px;margin:0 auto 16px;">
          <strong>REVOKED CERTIFICATE:</strong> This tenancy registration has been revoked by KSHRA. Reason: <?= e($row['revocation_reason'] ?: 'Administrative revocation') ?>.
        </div>
      <?php elseif (!$isApproved): ?>
        <div class="alert alert-warning" style="max-width:880px;margin:0 auto 16px;">
          <strong>PROVISIONAL RECORD — PENDING AUTHORISATION:</strong>
          This application is currently <strong><?= e(ucwords(str_replace('_', ' ', $row['status']))) ?></strong>
          (Payment: <strong><?= e(ucwords(str_replace('_', ' ', $row['payment_status']))) ?></strong>).
          It is <strong>not yet officially approved</strong> by a KSHRA Officer.
        </div>
      <?php endif; ?>

      <article class="certificate-sheet">
        <div class="certificate-header">
          <div style="display:flex;align-items:center;gap:14px;">
            <img src="/assets/images/logo.jpg" alt="Kano Homes Logo" style="width:58px;height:58px;object-fit:contain;border-radius:50%;">
            <div>
              <div style="font-size:0.75rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--green);">
                <?= e(AUTHORITY_NAME) ?>
              </div>
              <h1 style="font-size:1.45rem;margin-bottom:2px;">
                <?= $isApproved ? 'CERTIFICATE OF STATE TENANCY REGISTRATION' : 'PROVISIONAL TENANCY SUBMISSION RECORD' ?>
              </h1>
              <div class="text-small text-muted">GidaOnline Digital Housing &amp; Tenancy Registry</div>
            </div>
          </div>

          <div style="text-align:center;">
            <?= $qrSvg ?>
            <div style="font-size:0.7rem;color:var(--muted);margin-top:4px;">Scan to Verify Online</div>
          </div>
        </div>

        <div class="grid-3" style="margin-bottom:22px;gap:14px;">
          <div class="panel-muted" style="padding:12px;">
            <div class="text-small text-muted">Tracking ID</div>
            <strong style="font-size:1.05rem;color:var(--navy);"><?= e($row['tracking_id']) ?></strong>
          </div>
          <div class="panel-muted" style="padding:12px;">
            <div class="text-small text-muted">Certificate Reference</div>
            <strong><?= e($row['certificate_number'] ?: 'Pending Issuance') ?></strong>
          </div>
          <div class="panel-muted" style="padding:12px;">
            <div class="text-small text-muted">Verification Status</div>
            <?php if ($isApproved): ?>
              <span class="badge badge-success">Officially Approved &amp; Active</span>
            <?php elseif ($isRevoked): ?>
              <span class="badge badge-danger">Revoked</span>
            <?php else: ?>
              <span class="badge badge-warning">Pending Authorisation</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="grid-2" style="gap:18px;margin-bottom:22px;">
          <div class="panel-muted" style="padding:16px;">
            <h3 style="font-size:0.95rem;border-bottom:1px solid var(--border);padding-bottom:6px;">1. Registered Property</h3>
            <p class="text-small" style="margin-bottom:0;">
              <strong>Title:</strong> <?= e($row['property_title']) ?><br>
              <strong>Registry Code:</strong> <?= e($row['registry_code']) ?><br>
              <strong>Location:</strong> <?= e($row['neighborhood']) ?>, Kano State<br>
              <strong>Property Type:</strong> <?= e($row['property_type']) ?><br>
              <strong>Verified Landlord:</strong> <?= e($row['landlord_name']) ?>
            </p>
          </div>

          <div class="panel-muted" style="padding:16px;">
            <h3 style="font-size:0.95rem;border-bottom:1px solid var(--border);padding-bottom:6px;">2. Tenant &amp; Lease Particulars</h3>
            <p class="text-small" style="margin-bottom:0;">
              <strong>Registered Tenant:</strong> <?= e($displayName) ?><br>
              <strong>Occupancy Start:</strong> <?= e($row['tenancy_start_date'] ?: 'TBD') ?><br>
              <strong>Duration:</strong> <?= (int)$row['tenancy_duration_months'] ?> Months<br>
              <strong>Annual Rent:</strong> <?= format_naira($row['annual_rent']) ?><br>
              <strong>Filing Fee:</strong> <?= format_naira($row['registration_fee']) ?>
            </p>
          </div>

          <div class="panel-muted" style="padding:16px;">
            <h3 style="font-size:0.95rem;border-bottom:1px solid var(--border);padding-bottom:6px;">3. Payment &amp; Compliance Record</h3>
            <p class="text-small" style="margin-bottom:0;">
              <strong>Payment Reference:</strong> <?= e($row['payment_reference'] ?: 'Pending') ?><br>
              <strong>Payment Method:</strong> <?= e($row['payment_method']) ?><br>
              <strong>Payment Status:</strong> <?= e(ucwords(str_replace('_', ' ', $row['payment_status']))) ?><br>
              <strong>Laws Attestation:</strong> <?= (int)$row['laws_agreed'] === 1 ? 'Accepted Section 14 Act' : 'Pending' ?>
            </p>
          </div>

          <div class="panel-muted" style="padding:16px;">
            <h3 style="font-size:0.95rem;border-bottom:1px solid var(--border);padding-bottom:6px;">4. Issuing Authority &amp; Surety Status</h3>
            <p class="text-small" style="margin-bottom:0;">
              <strong>Surety / Guarantor:</strong> <?= !empty($row['guarantor_name']) ? 'On File with KSHRA' : 'Incomplete' ?><br>
              <strong>Next-of-Kin Records:</strong> <?= (!empty($row['nok1_name']) && !empty($row['nok2_name'])) ? '2 Relatives Indexed' : 'Incomplete' ?><br>
              <strong>Issue / Approval Date:</strong> <?= e($row['issued_at'] ?: 'Not Yet Issued') ?><br>
              <strong>Authorising Officer:</strong> <?= $isApproved ? e($row['officer_name'] . ' (' . $row['officer_designation'] . ')') : 'Pending KSHRA Registrar Sign-Off' ?>
            </p>
          </div>
        </div>

        <div style="border-top:1px solid var(--border);padding-top:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;font-size:0.78rem;color:var(--muted);">
          <span>
            Verification URL: <code><?= e($verifyUrl) ?></code>
          </span>
          <span>
            <?= $officer ? 'Officer Full-Access View' : 'Privacy-Protected Public Certificate (Sensitive PII restricted to authorised KSHRA officers)' ?>
          </span>
        </div>
      </article>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
