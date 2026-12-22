<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Helpers.php';

$pdo = Database::pdo();
$lookupId = trim((string)($_GET['tracking_id'] ?? ''));
$trackedApp = null;
$trackedProp = null;

if ($lookupId !== '') {
    $stmt = $pdo->prepare(
        'SELECT a.id, a.tracking_id, a.draft_token, a.current_step, a.status, a.payment_status,
                a.payment_reference, a.annual_rent, a.registration_fee, a.total_payable,
                a.tenant_full_name, a.submitted_at, a.updated_at, a.review_notes,
                p.title AS property_title, p.neighborhood, p.registry_code
         FROM tenancy_applications a
         JOIN properties p ON p.id = a.property_id
         WHERE UPPER(a.tracking_id) = UPPER(?)
         LIMIT 1'
    );
    $stmt->execute([$lookupId]);
    $trackedApp = $stmt->fetch();
}

$allProps = $pdo->query("SELECT id, registry_code, title, neighborhood FROM properties ORDER BY id ASC")->fetchAll();

$pageTitle = 'Track Application, Calculator & Dispute Desk — GidaOnline';
$activeNav = 'track';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">Citizen Services &amp; Tribunal Desk</span>
    <h1>Application Tracking, Rental Calculator &amp; Dispute Reporting</h1>
    <p style="color:#D7E1EC;max-width:740px;margin-bottom:0;">
      Track or resume an incomplete tenancy application, calculate total move-in statutory costs, or submit a formal tenancy dispute to KSHRA Mediation Officers.
    </p>
  </div>
</section>

<section class="section">
  <div class="container grid-2">
    <div class="panel">
      <span class="eyebrow">Tenancy Application Lookup</span>
      <h2>Track or Resume Application</h2>
      <form method="get" action="/track.php" style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;">
        <input type="text" name="tracking_id" class="form-control" style="flex:1;min-width:200px;" value="<?= e($lookupId) ?>" placeholder="Enter Tracking ID e.g. STHR-2026-4410" required>
        <button type="submit" class="btn btn-navy">Check Status</button>
      </form>

      <?php if ($lookupId !== '' && !$trackedApp): ?>
        <div class="alert alert-warning">
          No application record found for Tracking ID <strong><?= e($lookupId) ?></strong>.
        </div>
      <?php elseif ($trackedApp): ?>
        <?php $badge = status_badge_meta($trackedApp['status']); ?>
        <div class="panel-muted">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
            <strong><?= e($trackedApp['tracking_id']) ?></strong>
            <span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
          </div>
          <p class="text-small" style="margin-bottom:8px;">
            <strong>Property:</strong> <?= e($trackedApp['property_title']) ?> (<?= e($trackedApp['neighborhood']) ?>)<br>
            <strong>Applicant:</strong> <?= e($trackedApp['tenant_full_name'] ? mask_name($trackedApp['tenant_full_name']) : 'Draft Applicant') ?><br>
            <strong>Wizard Progress:</strong> Step <?= (int)$trackedApp['current_step'] ?> of 8<br>
            <strong>Payment Status:</strong> <?= e(ucwords(str_replace('_', ' ', $trackedApp['payment_status']))) ?>
            <?= $trackedApp['payment_reference'] ? '(' . e($trackedApp['payment_reference']) . ')' : '' ?><br>
            <strong>Last Updated:</strong> <?= e($trackedApp['updated_at']) ?>
          </p>
          <?php if (!empty($trackedApp['review_notes'])): ?>
            <div class="alert alert-info text-small" style="margin-bottom:10px;">
              <strong>Officer Note:</strong> <?= e($trackedApp['review_notes']) ?>
            </div>
          <?php endif; ?>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php if ($trackedApp['status'] === 'draft'): ?>
              <a href="/register-tenancy.php?draft=<?= e($trackedApp['draft_token']) ?>" class="btn btn-primary btn-sm">Resume Incomplete Application</a>
            <?php endif; ?>
            <a href="/certificate.php?id=<?= e($trackedApp['tracking_id']) ?>" class="btn btn-navy btn-sm">View Certificate / Record</a>
            <a href="/verify.php?id=<?= e($trackedApp['tracking_id']) ?>" class="btn btn-outline btn-sm">Verify Registry Status</a>
          </div>
        </div>
      <?php else: ?>
        <p class="text-small text-muted">
          Sample seeded records you can check right away: <code>STHR-2026-4410</code> or <code>STHR-2026-5892</code>.
        </p>
      <?php endif; ?>
    </div>

    <div class="panel" id="calculator">
      <span class="eyebrow">Financial Transparency Tool</span>
      <h2>Rental Cost Calculator</h2>
      <p class="text-small text-muted">Estimate total annual and move-in costs including KSHRA statutory filing fees.</p>

      <div class="form-grid" style="margin-bottom:14px;">
        <div class="form-group">
          <label for="calc-rent">Annual Rent (₦)</label>
          <input type="number" id="calc-rent" class="form-control" value="450000" min="50000" step="10000">
        </div>
        <div class="form-group">
          <label for="calc-caution">Caution Deposit (%)</label>
          <input type="number" id="calc-caution" class="form-control" value="10" min="0" max="50">
        </div>
        <div class="form-group">
          <label for="calc-service">Annual Service Charge (₦)</label>
          <input type="number" id="calc-service" class="form-control" value="15000" min="0" step="5000">
        </div>
        <div class="form-group">
          <label for="calc-years">Lease Duration (Years)</label>
          <select id="calc-years" class="form-control">
            <option value="1" selected>1 Year (12 Months)</option>
            <option value="2">2 Years (24 Months)</option>
          </select>
        </div>
      </div>

      <table class="data-table">
        <tbody>
          <tr><td>Total Rent for Period</td><td style="text-align:right;" id="calc-out-rent">₦450,000</td></tr>
          <tr><td>Refundable Caution Deposit</td><td style="text-align:right;" id="calc-out-caution">₦45,000</td></tr>
          <tr><td>Service Charge</td><td style="text-align:right;" id="calc-out-service">₦15,000</td></tr>
          <tr><td>KSHRA Tenancy Registration Fee</td><td style="text-align:right;color:var(--green);font-weight:700;">₦10,000</td></tr>
          <tr><td><strong>Total Estimated Outlay</strong></td><td style="text-align:right;font-weight:800;color:var(--navy);" id="calc-out-total">₦520,000</td></tr>
          <tr><td>Monthly Equivalent Rent</td><td style="text-align:right;" id="calc-out-monthly">₦37,500 / mo</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="section section-white" id="complaint">
  <div class="container">
    <div class="section-header">
      <span class="eyebrow">State Housing Regulatory Mediation Tribunal</span>
      <h2>Report a Tenancy Complaint or Dispute</h2>
      <p class="text-muted">Report unlawful eviction notices, arbitrary rent increases, deposit withholding, or suspected fraud directly to KSHRA Compliance Officers.</p>
    </div>

    <div class="panel" style="max-width:820px;">
      <form id="complaint-form">
        <div class="form-grid" style="margin-bottom:14px;">
          <div class="form-group">
            <label for="cmp-name">Full Name <span class="required-mark">*</span></label>
            <input type="text" id="cmp-name" name="complainant_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="cmp-phone">Phone Number <span class="required-mark">*</span></label>
            <input type="tel" id="cmp-phone" name="complainant_phone" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="cmp-email">Email Address</label>
            <input type="email" id="cmp-email" name="complainant_email" class="form-control">
          </div>
          <div class="form-group">
            <label for="cmp-role">Your Role <span class="required-mark">*</span></label>
            <select id="cmp-role" name="complainant_role" class="form-control" required>
              <option value="tenant">Tenant</option>
              <option value="landlord">Landlord</option>
              <option value="neighbor">Neighbor / Witness</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div class="form-group">
            <label for="cmp-category">Dispute Category <span class="required-mark">*</span></label>
            <select id="cmp-category" name="category" class="form-control" required>
              <option value="illegal_eviction">Illegal Eviction / Insufficient Notice</option>
              <option value="unapproved_rent_hike">Unapproved Mid-Tenancy Rent Hike</option>
              <option value="deposit_dispute">Caution Deposit / Maintenance Dispute</option>
              <option value="property_damage">Property Damage / Absconding</option>
              <option value="fraud_suspected">Suspected Rental Fraud</option>
              <option value="other">Other Regulatory Issue</option>
            </select>
          </div>
          <div class="form-group">
            <label for="cmp-tracking">Related Tracking ID (Optional)</label>
            <input type="text" id="cmp-tracking" name="tracking_id" class="form-control" placeholder="e.g. STHR-2026-4410">
          </div>
        </div>

        <div class="form-group" style="margin-bottom:14px;">
          <label for="cmp-prop">Related Property (Optional)</label>
          <select id="cmp-prop" name="property_id" class="form-control">
            <option value="">Not linked to a listed property</option>
            <?php foreach ($allProps as $pr): ?>
              <option value="<?= (int)$pr['id'] ?>"><?= e($pr['registry_code'] . ' — ' . $pr['title'] . ' (' . $pr['neighborhood'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:14px;">
          <label for="cmp-subject">Complaint Subject <span class="required-mark">*</span></label>
          <input type="text" id="cmp-subject" name="subject" class="form-control" required placeholder="Brief summary of the dispute">
        </div>

        <div class="form-group" style="margin-bottom:16px;">
          <label for="cmp-desc">Detailed Statement of Facts <span class="required-mark">*</span></label>
          <textarea id="cmp-desc" name="description" class="form-control" required placeholder="Include dates, notices served, and relevant details..."></textarea>
        </div>

        <div id="complaint-feedback"></div>
        <button type="submit" class="btn btn-primary">Submit Formal Complaint to KSHRA</button>
      </form>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const rIn = document.getElementById('calc-rent');
  const cIn = document.getElementById('calc-caution');
  const sIn = document.getElementById('calc-service');
  const yIn = document.getElementById('calc-years');

  function updateCalc() {
    const annual = Math.max(0, Number(rIn.value || 0));
    const years = Math.max(1, Number(yIn.value || 1));
    const cautionPct = Math.max(0, Number(cIn.value || 0));
    const service = Math.max(0, Number(sIn.value || 0));

    const totalRent = annual * years;
    const caution = Math.round((annual * cautionPct) / 100);
    const totalService = service * years;
    const regFee = 10000;
    const total = totalRent + caution + totalService + regFee;

    document.getElementById('calc-out-rent').textContent = window.GidaOnline.formatNaira(totalRent);
    document.getElementById('calc-out-caution').textContent = window.GidaOnline.formatNaira(caution);
    document.getElementById('calc-out-service').textContent = window.GidaOnline.formatNaira(totalService);
    document.getElementById('calc-out-total').textContent = window.GidaOnline.formatNaira(total);
    document.getElementById('calc-out-monthly').textContent = window.GidaOnline.formatNaira(Math.round(annual / 12)) + ' / mo';
  }

  [rIn, cIn, sIn, yIn].forEach((el) => el.addEventListener('input', updateCalc));
  updateCalc();

  const cmpForm = document.getElementById('complaint-form');
  const cmpFeedback = document.getElementById('complaint-feedback');
  cmpForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    cmpFeedback.innerHTML = '';
    const fd = new FormData(cmpForm);
    const res = await window.GidaOnline.api('/api/complaints.php', {
      method: 'POST',
      body: Object.fromEntries(fd.entries()),
    });
    if (res.ok) {
      cmpFeedback.innerHTML = `<div class="alert alert-success">Complaint registered successfully. Reference Code: <strong>${res.reference_code}</strong>. Our Compliance Desk has been notified.</div>`;
      cmpForm.reset();
    } else {
      cmpFeedback.innerHTML = `<div class="alert alert-danger">${res.error || 'Unable to submit complaint.'}</div>`;
    }
  });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
