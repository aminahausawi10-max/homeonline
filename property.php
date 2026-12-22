<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Helpers.php';

$user = Auth::requireUser();
$pdo = Database::pdo();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT p.*, l.full_name AS landlord_name, l.phone AS landlord_phone, l.verification_status AS landlord_verified, l.verified_at AS landlord_verified_at
     FROM properties p
     JOIN landlords l ON l.id = p.landlord_id
     WHERE p.id = ? AND p.verification_status = 'verified'
     LIMIT 1"
);
$stmt->execute([$id]);
$prop = $stmt->fetch();

if (!$prop) {
    http_response_code(404);
    $pageTitle = 'Property Not Found — GidaOnline';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="panel"><h1>Property Not Found</h1><p>This listing does not exist or is not currently verified on the public registry.</p><a href="/properties.php" class="btn btn-primary">Return to Property Directory</a></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$photosStmt = $pdo->prepare('SELECT * FROM property_photos WHERE property_id = ? ORDER BY is_primary DESC, sort_order ASC');
$photosStmt->execute([$id]);
$photos = $photosStmt->fetchAll();
if (empty($photos)) {
    $photos = [['file_path' => '/assets/images/properties/prop-101.jpg', 'caption' => $prop['title']]];
}

$amenities = json_decode((string)$prop['amenities_json'], true);
if (!is_array($amenities)) {
    $amenities = [];
}

$totalFirstYear = (int)$prop['annual_rent'] + (int)$prop['caution_deposit'] + (int)$prop['service_charge'] + STATE_REGISTRATION_FEE;

$pageTitle = $prop['title'] . ' — GidaOnline KSHRA';
$activeNav = 'properties';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm">
  <div class="container">
    <nav aria-label="Breadcrumb" class="text-small text-muted" style="margin-bottom:16px;">
      <a href="/index.php">Home</a> / <a href="/properties.php">Browse Properties</a> / <span><?= e($prop['registry_code']) ?></span>
    </nav>

    <div style="display:grid;grid-template-columns:1.35fr 0.85fr;gap:28px;align-items:start;" class="property-detail-layout">
      <div>
        <div class="gallery-stage">
          <img id="main-gallery-img" src="<?= e($photos[0]['file_path']) ?>" alt="<?= e($photos[0]['caption'] ?: $prop['title']) ?>">
          <div id="main-gallery-caption" style="color:#E2E8F0;font-size:0.82rem;margin-top:8px;">
            <?= e($photos[0]['caption'] ?: $prop['title']) ?> (Original aspect ratio preserved)
          </div>
        </div>

        <?php if (count($photos) > 1): ?>
          <div class="gallery-thumbs" role="list" aria-label="Property gallery thumbnails">
            <?php foreach ($photos as $idx => $photo): ?>
              <button type="button"
                      class="gallery-thumb <?= $idx === 0 ? 'is-active' : '' ?>"
                      data-gallery-src="<?= e($photo['file_path']) ?>"
                      data-gallery-caption="<?= e($photo['caption'] ?: $prop['title']) ?>">
                <img src="<?= e($photo['file_path']) ?>" alt="<?= e($photo['caption'] ?: 'Property photo ' . ($idx + 1)) ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="panel" style="margin-top:24px;">
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
            <span class="badge badge-neutral"><?= e($prop['registry_code']) ?></span>
            <span class="badge badge-success"><?= e($prop['condition_type']) ?></span>
            <?php if ($prop['landlord_verified'] === 'verified'): ?>
              <span class="badge badge-success">Landlord Identity &amp; Title Verified</span>
            <?php endif; ?>
            <span class="badge badge-gold"><?= e(ucfirst($prop['listing_status'])) ?> Listing</span>
          </div>

          <h1><?= e($prop['title']) ?></h1>
          <p class="text-muted" style="margin-bottom:18px;">
            <?= e($prop['street_address']) ?> &middot; <strong><?= e($prop['neighborhood']) ?></strong>, Kano State
          </p>

          <div class="grid-4" style="margin-bottom:20px;">
            <div class="panel-muted" style="padding:12px;">
              <div class="text-small text-muted">Property Type</div>
              <strong><?= e($prop['property_type']) ?></strong>
            </div>
            <div class="panel-muted" style="padding:12px;">
              <div class="text-small text-muted">Bedrooms</div>
              <strong><?= (int)$prop['bedrooms'] ?></strong>
            </div>
            <div class="panel-muted" style="padding:12px;">
              <div class="text-small text-muted">Bathrooms</div>
              <strong><?= (int)$prop['bathrooms'] ?></strong>
            </div>
            <div class="panel-muted" style="padding:12px;">
              <div class="text-small text-muted">Coordinates</div>
              <strong><?= number_format((float)$prop['latitude'], 4) ?>, <?= number_format((float)$prop['longitude'], 4) ?></strong>
            </div>
          </div>

          <h3>Property Overview &amp; Amenities</h3>
          <p><?= nl2br(e($prop['description'])) ?></p>

          <?php if (!empty($amenities)): ?>
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
              <?php foreach ($amenities as $item): ?>
                <span class="badge badge-neutral"><?= e((string)$item) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <aside style="display:flex;flex-direction:column;gap:20px;">
        <div class="panel">
          <?php
            $propOption = $prop['listing_option'] ?: 'rent';
            $taxSummary = compute_property_taxes($pdo, (int)$prop['annual_rent'], $propOption);
          ?>
          <span class="eyebrow">Transparent Payment &amp; Government Taxes</span>
          <div style="font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:var(--green);margin-bottom:14px;">
            <?= format_naira($prop['annual_rent']) ?>
            <span class="text-small text-muted" style="font-weight:500;">
              <?= $propOption === 'purchase' ? 'Purchase Price' : '/ year' ?>
            </span>
          </div>

          <table class="data-table" style="margin-bottom:16px;">
            <tbody>
              <tr>
                <td>
                  <strong><?= $propOption === 'purchase' ? 'Property Purchase Price' : 'Annual Property Rent' ?></strong>
                </td>
                <td style="text-align:right;font-weight:700;"><?= format_naira($prop['annual_rent']) ?></td>
              </tr>
              <tr>
                <td>
                  <strong>Administrative Fee</strong> <span class="badge badge-neutral">5%</span>
                  <div class="text-small text-muted">Portal processing, verification &amp; regulatory administration (5% of property price).</div>
                </td>
                <td style="text-align:right;font-weight:700;color:var(--navy);"><?= format_naira($taxSummary['admin_fee']) ?></td>
              </tr>
              <?php foreach ($taxSummary['items'] as $tax): ?>
                <tr>
                  <td>
                    <strong><?= e($tax['name']) ?></strong>
                    <?php if ($tax['charge_type'] === 'percentage'): ?>
                      <span class="badge badge-neutral"><?= e((string)$tax['amount_or_rate']) ?>%</span>
                    <?php endif; ?>
                    <div class="text-small text-muted"><?= e($tax['description']) ?></div>
                    <div class="text-small" style="color:var(--navy);">Authority: <strong><?= e($tax['authority_name']) ?></strong></div>
                    <?php if (!empty($tax['payment_portal_url'])): ?>
                      <div class="text-small"><a href="<?= e($tax['payment_portal_url']) ?>" target="_blank" rel="noopener">Official Payment Portal &rarr;</a></div>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right;font-weight:700;color:var(--green);"><?= format_naira($tax['calculated_amount']) ?></td>
                </tr>
              <?php endforeach; ?>
              <tr>
                <td><strong>Total Amount Payable</strong></td>
                <td style="text-align:right;font-weight:800;color:var(--navy);font-size:1.1rem;"><?= format_naira($taxSummary['total_payable']) ?></td>
              </tr>
            </tbody>
          </table>

          <?php if ($prop['listing_status'] === 'active'): ?>
            <form id="user-payment-form" style="margin-bottom:10px;">
              <input type="hidden" name="property_id" value="<?= (int)$prop['id'] ?>">
              <div class="form-group" style="margin-bottom:10px;">
                <label for="up-method">Payment Method</label>
                <select id="up-method" name="payment_method" class="form-control">
                  <option value="Bank Transfer">Treasury / Bank Transfer</option>
                  <option value="Debit Card">Debit Card (Paystack)</option>
                  <option value="USSD">USSD Channel</option>
                </select>
              </div>
              <div id="up-feedback"></div>
              <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-bottom:8px;">
                Confirm &amp; Proceed to Payment (<?= format_naira($taxSummary['total_payable']) ?>)
              </button>
            </form>
            <a href="/register-tenancy.php?property_id=<?= (int)$prop['id'] ?>" class="btn btn-navy" style="width:100%;margin-bottom:10px;">
              Proceed to 8-Step Tenancy Registration
            </a>
          <?php else: ?>
            <div class="alert alert-warning">This property is currently marked as <strong><?= e($prop['listing_status']) ?></strong>.</div>
          <?php endif; ?>

          <div style="display:flex;gap:8px;">
            <button type="button" class="btn btn-outline" style="flex:1;" data-save-prop="<?= (int)$prop['id'] ?>">Save</button>
            <button type="button" class="btn btn-outline" style="flex:1;" data-compare-prop="<?= (int)$prop['id'] ?>">Compare</button>
          </div>
        </div>

        <div class="panel">
          <h3>Verified Landlord Record</h3>
          <p class="text-small" style="margin-bottom:8px;">
            <strong>Owner / Manager:</strong> <?= e($prop['landlord_name']) ?><br>
            <strong>Verification:</strong>
            <?= $prop['landlord_verified'] === 'verified' ? '<span class="badge badge-success">Verified by KSHRA</span>' : '<span class="badge badge-warning">Pending Verification</span>' ?>
          </p>
          <p class="text-small text-muted" style="margin-bottom:14px;">
            Send an inspection enquiry to the KSHRA Property &amp; Landlord Desk.
          </p>

          <form id="enquiry-form">
            <input type="hidden" name="property_id" value="<?= (int)$prop['id'] ?>">
            <div class="form-group" style="margin-bottom:10px;">
              <label for="enq-name">Your Full Name <span class="required-mark">*</span></label>
              <input type="text" id="enq-name" name="sender_name" class="form-control" required>
            </div>
            <div class="form-group" style="margin-bottom:10px;">
              <label for="enq-phone">Phone Number <span class="required-mark">*</span></label>
              <input type="tel" id="enq-phone" name="sender_phone" class="form-control" required placeholder="e.g. 0803 123 4567">
            </div>
            <div class="form-group" style="margin-bottom:10px;">
              <label for="enq-email">Email Address <span class="required-mark">*</span></label>
              <input type="email" id="enq-email" name="sender_email" class="form-control" required>
            </div>
            <div class="form-group" style="margin-bottom:12px;">
              <label for="enq-message">Message / Inspection Request <span class="required-mark">*</span></label>
              <textarea id="enq-message" name="message" class="form-control" required placeholder="Ask about inspection times, utilities, or tenancy terms..."></textarea>
            </div>
            <div id="enquiry-feedback"></div>
            <button type="submit" class="btn btn-navy" style="width:100%;">Send Enquiry to Landlord</button>
          </form>
        </div>
      </aside>
    </div>
  </div>
</section>

<style>
  @media (max-width: 960px) {
    .property-detail-layout { grid-template-columns: 1fr !important; }
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const mainImg = document.getElementById('main-gallery-img');
  const mainCap = document.getElementById('main-gallery-caption');
  document.querySelectorAll('.gallery-thumb').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.gallery-thumb').forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      mainImg.src = btn.getAttribute('data-gallery-src');
      mainCap.textContent = btn.getAttribute('data-gallery-caption') + ' (Original aspect ratio preserved)';
    });
  });

  const upForm = document.getElementById('user-payment-form');
  const upFeedback = document.getElementById('up-feedback');
  if (upForm) {
    upForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      upFeedback.innerHTML = '';
      const fd = new FormData(upForm);
      const res = await window.GidaOnline.api('/api/user_payment.php', {
        method: 'POST',
        body: Object.fromEntries(fd.entries()),
      });
      if (!res.ok) {
        upFeedback.innerHTML = `<div class="alert alert-danger">${res.error || 'Payment initialization failed.'}</div>`;
        return;
      }
      if (res.requires_redirect && res.authorization_url) {
        window.location.href = res.authorization_url;
        return;
      }
      upFeedback.innerHTML = `
        <div class="alert alert-success text-small" style="margin-bottom:12px;">
          <strong>Payment Successful!</strong> Reference: <strong>${res.transaction_ref}</strong><br>
          Thank you for completing your payment. For further information, assistance or property-related enquiries, please contact our customer support team.
        </div>
        <div class="panel-muted" style="padding:14px;border-left:4px solid var(--green);margin-bottom:12px;">
          <strong style="color:var(--navy);display:block;margin-bottom:6px;">Customer Support: +234 704 700 0070</strong>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <a href="https://wa.me/2347047000070" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Chat on WhatsApp</a>
            <a href="tel:+2347047000070" class="btn btn-navy btn-sm">Call Customer Support</a>
            <a href="/account.php" class="btn btn-outline btn-sm">My Account &amp; Records</a>
          </div>
        </div>
      `;
    });
  }

  const form = document.getElementById('enquiry-form');
  const feedback = document.getElementById('enquiry-feedback');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    feedback.innerHTML = '';
    const fd = new FormData(form);
    const payload = Object.fromEntries(fd.entries());
    const res = await window.GidaOnline.api('/api/enquiries.php', {
      method: 'POST',
      body: payload,
    });
    if (res.ok) {
      feedback.innerHTML = '<div class="alert alert-success">' + res.message + '</div>';
      form.reset();
    } else {
      feedback.innerHTML = '<div class="alert alert-danger">' + (res.error || 'Unable to submit enquiry.') + '</div>';
    }
  });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
