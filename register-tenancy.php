<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Helpers.php';

Auth::requireUser();

$pdo = Database::pdo();
$properties = $pdo->query(
    "SELECT p.*, l.full_name AS landlord_name
     FROM properties p
     JOIN landlords l ON l.id = p.landlord_id
     WHERE p.verification_status = 'verified' AND p.listing_status = 'active'
     ORDER BY p.is_featured DESC, p.id ASC"
)->fetchAll();

$selectedPropId = (int)($_GET['property_id'] ?? ($properties[0]['id'] ?? 0));
$draftToken = trim((string)($_GET['draft'] ?? ''));

$pageTitle = '8-Step Tenancy Registration Wizard — GidaOnline KSHRA';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">State Tenancy &amp; Surety Dossier</span>
    <h1>Tenancy Registration Application</h1>
    <p style="color:#D7E1EC;max-width:760px;margin-bottom:0;">
      Complete all 8 statutory steps. Your progress saves automatically so you can continue an incomplete application at any time.
    </p>
  </div>
</section>

<section class="section-sm">
  <div class="container">
    <div id="wizard-status-bar" class="panel-muted" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px;">
      <div>
        <strong>Tracking ID:</strong> <span id="wiz-tracking-id">Initializing...</span>
        &nbsp;&middot;&nbsp;
        <span class="text-small text-muted" id="wiz-autosave-status">Ready</span>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        <span class="badge badge-neutral" id="wiz-payment-badge">Payment: Unpaid</span>
        <button type="button" class="btn btn-outline btn-sm" id="wiz-copy-resume-btn">Copy Resume Link</button>
      </div>
    </div>

    <div class="wizard-steps" role="tablist" aria-label="Registration steps">
      <button type="button" class="wizard-step-tab is-active" data-step-tab="1"><strong>Step 1</strong>Property &amp; Payment</button>
      <button type="button" class="wizard-step-tab" data-step-tab="2"><strong>Step 2</strong>Tenancy Laws</button>
      <button type="button" class="wizard-step-tab" data-step-tab="3"><strong>Step 3</strong>Primary Tenant</button>
      <button type="button" class="wizard-step-tab" data-step-tab="4"><strong>Step 4</strong>Employment</button>
      <button type="button" class="wizard-step-tab" data-step-tab="5"><strong>Step 5</strong>Family &amp; Dependents</button>
      <button type="button" class="wizard-step-tab" data-step-tab="6"><strong>Step 6</strong>Next-of-Kin (2)</button>
      <button type="button" class="wizard-step-tab" data-step-tab="7"><strong>Step 7</strong>Legal Guarantor</button>
      <button type="button" class="wizard-step-tab" data-step-tab="8"><strong>Step 8</strong>Review &amp; Submit</button>
    </div>

    <div id="wizard-alert-box"></div>

    <form id="wizard-form" class="panel" novalidate>
      <input type="hidden" id="wiz-draft-token" value="<?= e($draftToken) ?>">
      <input type="hidden" id="wiz-initial-prop" value="<?= (int)$selectedPropId ?>">

      <!-- STEP 1: PROPERTY & PAYMENT -->
      <div class="wizard-pane" data-step-pane="1">
        <h2>Step 1: Property &amp; Statutory Payment Information</h2>
        <p class="text-muted">Confirm the verified rental property and initialize payment for Annual Rent + ₦10,000 State Filing Fee.</p>

        <div class="grid-2" style="margin-bottom:20px;">
          <div class="form-group">
            <label for="w-property-id">Select Verified Property <span class="required-mark">*</span></label>
            <select id="w-property-id" name="property_id" class="form-control">
              <?php foreach ($properties as $pr): ?>
                <option value="<?= (int)$pr['id'] ?>"
                        data-rent="<?= (int)$pr['annual_rent'] ?>"
                        data-title="<?= e($pr['title']) ?>"
                        data-area="<?= e($pr['neighborhood']) ?>"
                        data-landlord="<?= e($pr['landlord_name']) ?>"
                        <?= (int)$pr['id'] === $selectedPropId ? 'selected' : '' ?>>
                  <?= e($pr['registry_code'] . ' — ' . $pr['title'] . ' (' . format_naira($pr['annual_rent']) . '/yr)') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="w-payment-method">Preferred Payment Channel <span class="required-mark">*</span></label>
            <select id="w-payment-method" name="payment_method" class="form-control">
              <option value="Bank Transfer">Treasury / Bank Transfer</option>
              <option value="Debit Card">Debit Card (Paystack Gateway)</option>
              <option value="USSD">Bank USSD Channel</option>
            </select>
          </div>
        </div>

        <div class="panel-muted" style="margin-bottom:20px;">
          <h3 style="margin-bottom:10px;">Fee &amp; Payment Verification Summary</h3>
          <table class="data-table" style="margin-bottom:14px;">
            <tbody>
              <tr><td>Selected Property</td><td style="text-align:right;" id="w-sum-title">—</td></tr>
              <tr><td>Verified Landlord</td><td style="text-align:right;" id="w-sum-landlord">—</td></tr>
              <tr><td>Annual Property Rent</td><td style="text-align:right;font-weight:700;" id="w-sum-rent">₦0</td></tr>
              <tr><td>State Tenancy Registration Fee</td><td style="text-align:right;color:var(--green);font-weight:700;">₦10,000</td></tr>
              <tr><td><strong>Total Statutory Payable</strong></td><td style="text-align:right;font-weight:800;color:var(--navy);" id="w-sum-total">₦0</td></tr>
            </tbody>
          </table>

          <div class="alert alert-info text-small" id="w-payment-info-box">
            <strong>Payment Gateway Notice:</strong>
            <?= PAYMENT_MODE === 'paystack_live'
              ? 'Paystack live checkout is enabled. Upon redirection and successful charge, payment status updates automatically.'
              : 'Treasury Reconciliation / Sandbox Mode is active (live Paystack keys not configured). Generating an invoice creates a reference marked <strong>Pending Verification</strong> until reconciled by an authorized KSHRA Finance Officer or configured Paystack webhook.' ?>
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
            <button type="button" class="btn btn-navy" id="w-init-payment-btn">Initialize Payment &amp; Generate Reference</button>
            <span class="text-small" id="w-payment-ref-text">No payment reference generated yet.</span>
          </div>
        </div>
      </div>

      <!-- STEP 2: TENANCY LAWS & AGREEMENT -->
      <div class="wizard-pane" data-step-pane="2" style="display:none;">
        <h2>Step 2: Government Tenancy Laws &amp; Agreement</h2>
        <p class="text-muted">Review the statutory clauses under Section 14 of the Kano State Tenancy &amp; Housing Regulatory Act.</p>

        <div class="panel-muted" style="margin-bottom:18px;">
          <ol style="padding-left:20px;margin-bottom:0;display:flex;flex-direction:column;gap:8px;font-size:0.92rem;">
            <li><strong>Mandatory State Tenancy Registration:</strong> Truthful tenant, workplace, family, next-of-kin, and guarantor records must be filed prior to occupancy.</li>
            <li><strong>Statutory Notice Periods (3–6 Months):</strong> Landlords shall not increase rent mid-tenancy or evict without serving statutory written notice registered with KSHRA.</li>
            <li><strong>Maintenance &amp; Care:</strong> Landlord handles structural repairs; tenant maintains cleanliness and repairs willful/negligent damage.</li>
            <li><strong>Ban on Illegal Subletting:</strong> Transferring or subletting premises to unregistered third parties is strictly prohibited.</li>
            <li><strong>Guarantor &amp; Law Enforcement Tracing:</strong> KSHRA and Law Enforcement Agencies are legally empowered to trace the registered Legal Guarantor, Relatives, and Workplace if the tenant absconds owing rent or commits an offense.</li>
            <li><strong>Tribunal Mediation:</strong> All disputes must be referred to the State Housing Regulatory Mediation Tribunal.</li>
          </ol>
        </div>

        <div class="form-grid" style="margin-bottom:16px;">
          <div class="form-group">
            <label for="w-start-date">Proposed Tenancy Start Date <span class="required-mark">*</span></label>
            <input type="date" id="w-start-date" name="tenancy_start_date" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-duration">Lease Duration (Months) <span class="required-mark">*</span></label>
            <select id="w-duration" name="tenancy_duration_months" class="form-control">
              <option value="12" selected>12 Months (1 Year)</option>
              <option value="24">24 Months (2 Years)</option>
            </select>
          </div>
        </div>

        <label style="display:flex;align-items:flex-start;gap:10px;padding:14px;border:1px solid var(--border-strong);border-radius:4px;background:var(--bg-light);cursor:pointer;">
          <input type="checkbox" id="w-laws-agreed" name="laws_agreed" value="1" style="margin-top:4px;">
          <span>I have read, understood, and agree to abide by all State Government Tenancy Laws and Regulations. <span class="required-mark">*</span></span>
        </label>
      </div>

      <!-- STEP 3: PRIMARY TENANT -->
      <div class="wizard-pane" data-step-pane="3" style="display:none;">
        <h2>Step 3: Primary Tenant Information</h2>
        <p class="text-muted">Provide verified identification and contact details for the primary resident.</p>

        <div class="panel-muted" style="margin-bottom:18px;display:flex;flex-wrap:wrap;gap:16px;align-items:center;">
          <div style="width:96px;height:96px;border:1px solid var(--border-strong);background:var(--white);border-radius:4px;overflow:hidden;display:grid;place-items:center;">
            <img id="w-passport-preview" src="" alt="Passport preview" style="display:none;width:100%;height:100%;object-fit:cover;">
            <span id="w-passport-placeholder" class="text-small text-muted">No Photo</span>
          </div>
          <div>
            <label for="w-passport-file" style="font-weight:700;display:block;margin-bottom:6px;">Passport Photograph (JPEG/PNG/WebP, max 5MB)</label>
            <input type="file" id="w-passport-file" accept="image/jpeg,image/png,image/webp">
            <div class="form-hint" id="w-passport-status">Optional during draft, recommended for ID verification.</div>
          </div>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="w-tenant-name">Full Legal Name <span class="required-mark">*</span></label>
            <input type="text" id="w-tenant-name" name="tenant_full_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-tenant-phone">Phone Number <span class="required-mark">*</span></label>
            <input type="tel" id="w-tenant-phone" name="tenant_phone" class="form-control" required placeholder="0803 123 4567">
          </div>
          <div class="form-group">
            <label for="w-tenant-email">Email Address <span class="required-mark">*</span></label>
            <input type="email" id="w-tenant-email" name="tenant_email" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-tenant-nin">11-Digit NIN <span class="required-mark">*</span></label>
            <input type="text" id="w-tenant-nin" name="tenant_nin" class="form-control" maxlength="11" required placeholder="11 digits">
          </div>
          <div class="form-group">
            <label for="w-tenant-occ">Occupation / Profession <span class="required-mark">*</span></label>
            <input type="text" id="w-tenant-occ" name="tenant_occupation" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-tenant-curr-addr">Current Residential Address <span class="required-mark">*</span></label>
            <input type="text" id="w-tenant-curr-addr" name="tenant_current_address" class="form-control" required>
          </div>
        </div>
        <div class="form-group" style="margin-top:16px;">
          <label for="w-tenant-work-addr">Full Business / Workplace Address <span class="required-mark">*</span></label>
          <input type="text" id="w-tenant-work-addr" name="tenant_workplace_address" class="form-control" required>
        </div>
      </div>

      <!-- STEP 4: EMPLOYMENT & WORKPLACE -->
      <div class="wizard-pane" data-step-pane="4" style="display:none;">
        <h2>Step 4: Employment &amp; Workplace Information</h2>
        <p class="text-muted">Provide verifiable workplace details and a supervisor or colleague contact.</p>

        <div class="form-grid">
          <div class="form-group">
            <label for="w-emp-name">Employer / Company / Market Name <span class="required-mark">*</span></label>
            <input type="text" id="w-emp-name" name="employer_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-emp-dept">Workplace Department / Shop No. <span class="required-mark">*</span></label>
            <input type="text" id="w-emp-dept" name="workplace_department" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-sup-name">Supervisor or Colleague Full Name <span class="required-mark">*</span></label>
            <input type="text" id="w-sup-name" name="supervisor_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-sup-phone">Supervisor / Colleague Phone <span class="required-mark">*</span></label>
            <input type="tel" id="w-sup-phone" name="supervisor_phone" class="form-control" required>
          </div>
        </div>
      </div>

      <!-- STEP 5: FAMILY & DEPENDENTS -->
      <div class="wizard-pane" data-step-pane="5" style="display:none;">
        <h2>Step 5: Family &amp; Dependents</h2>
        <p class="text-muted">Record household composition for occupancy compliance and emergency contact.</p>

        <div class="form-grid">
          <div class="form-group">
            <label for="w-marital">Marital Status <span class="required-mark">*</span></label>
            <select id="w-marital" name="marital_status" class="form-control" required>
              <option value="">Select Marital Status</option>
              <option value="Married">Married</option>
              <option value="Single">Single</option>
              <option value="Divorced / Widowed">Divorced / Widowed</option>
            </select>
          </div>
          <div class="form-group">
            <label for="w-dependents">Number of Children / Dependents <span class="required-mark">*</span></label>
            <input type="number" id="w-dependents" name="dependents_count" class="form-control" min="0" max="30" value="0" required>
          </div>
          <div class="form-group">
            <label for="w-spouse-name">Spouse Full Name (Required if Married)</label>
            <input type="text" id="w-spouse-name" name="spouse_name" class="form-control">
          </div>
          <div class="form-group">
            <label for="w-spouse-phone">Spouse Phone Number</label>
            <input type="tel" id="w-spouse-phone" name="spouse_phone" class="form-control">
          </div>
        </div>
      </div>

      <!-- STEP 6: TWO NEXT-OF-KIN -->
      <div class="wizard-pane" data-step-pane="6" style="display:none;">
        <h2>Step 6: Two Next-of-Kin Records</h2>
        <p class="text-muted">Two distinct family relatives must be registered for statutory emergency and tracing records.</p>

        <div class="panel-muted" style="margin-bottom:18px;">
          <h3>Relative 1 (Primary Next-of-Kin)</h3>
          <div class="form-grid">
            <div class="form-group">
              <label for="w-nok1-name">Full Name <span class="required-mark">*</span></label>
              <input type="text" id="w-nok1-name" name="nok1_name" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="w-nok1-rel">Relationship <span class="required-mark">*</span></label>
              <input type="text" id="w-nok1-rel" name="nok1_relationship" class="form-control" required placeholder="e.g. Father, Brother, Spouse">
            </div>
            <div class="form-group">
              <label for="w-nok1-phone">Phone Number <span class="required-mark">*</span></label>
              <input type="tel" id="w-nok1-phone" name="nok1_phone" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="w-nok1-addr">Full Residential Address <span class="required-mark">*</span></label>
              <input type="text" id="w-nok1-addr" name="nok1_address" class="form-control" required>
            </div>
          </div>
        </div>

        <div class="panel-muted">
          <h3>Relative 2 (Secondary Next-of-Kin)</h3>
          <div class="form-grid">
            <div class="form-group">
              <label for="w-nok2-name">Full Name <span class="required-mark">*</span></label>
              <input type="text" id="w-nok2-name" name="nok2_name" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="w-nok2-rel">Relationship <span class="required-mark">*</span></label>
              <input type="text" id="w-nok2-rel" name="nok2_relationship" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="w-nok2-phone">Phone Number <span class="required-mark">*</span></label>
              <input type="tel" id="w-nok2-phone" name="nok2_phone" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="w-nok2-addr">Full Residential Address <span class="required-mark">*</span></label>
              <input type="text" id="w-nok2-addr" name="nok2_address" class="form-control" required>
            </div>
          </div>
        </div>
      </div>

      <!-- STEP 7: LEGAL GUARANTOR -->
      <div class="wizard-pane" data-step-pane="7" style="display:none;">
        <h2>Step 7: Legal Guarantor (Surety) Information</h2>
        <p class="text-muted">Required for statutory accountability in cases of unpaid rent, property damage, or absconding.</p>

        <div class="form-grid">
          <div class="form-group">
            <label for="w-gua-name">Guarantor Full Name <span class="required-mark">*</span></label>
            <input type="text" id="w-gua-name" name="guarantor_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-gua-rel">Relationship to Tenant <span class="required-mark">*</span></label>
            <input type="text" id="w-gua-rel" name="guarantor_relationship" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-gua-phone">Guarantor Phone Number <span class="required-mark">*</span></label>
            <input type="tel" id="w-gua-phone" name="guarantor_phone" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-gua-nin">Guarantor 11-Digit NIN <span class="required-mark">*</span></label>
            <input type="text" id="w-gua-nin" name="guarantor_nin" class="form-control" maxlength="11" required>
          </div>
          <div class="form-group">
            <label for="w-gua-work">Guarantor Occupation &amp; Workplace Address <span class="required-mark">*</span></label>
            <input type="text" id="w-gua-work" name="guarantor_workplace" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="w-gua-addr">Guarantor Residential Address <span class="required-mark">*</span></label>
            <input type="text" id="w-gua-addr" name="guarantor_address" class="form-control" required>
          </div>
        </div>
      </div>

      <!-- STEP 8: REVIEW, CONSENT & SUBMISSION -->
      <div class="wizard-pane" data-step-pane="8" style="display:none;">
        <h2>Step 8: Review, Consent &amp; Final Submission</h2>
        <p class="text-muted">Verify all submitted details carefully before submitting to the KSHRA Registry for officer review.</p>

        <div id="w-review-summary" class="panel-muted" style="margin-bottom:18px;"></div>

        <div class="form-group" style="margin-bottom:14px;">
          <label for="w-digital-sig">Full Legal Name (Digital Signature) <span class="required-mark">*</span></label>
          <input type="text" id="w-digital-sig" name="digital_signature" class="form-control" required placeholder="Type your full name exactly as declared">
        </div>

        <label style="display:flex;align-items:flex-start;gap:10px;padding:14px;border:1px solid var(--border-strong);border-radius:4px;background:var(--bg-light);cursor:pointer;">
          <input type="checkbox" id="w-consent" name="consent_confirmed" value="1" style="margin-top:4px;">
          <span>I solemnly declare that all information provided in Steps 1–7 is accurate, and I understand that official government certificate issuance occurs only after payment verification and KSHRA officer authorization. <span class="required-mark">*</span></span>
        </label>
      </div>

      <!-- NAVIGATION CONTROLS -->
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:28px;padding-top:18px;border-top:1px solid var(--border);gap:12px;flex-wrap:wrap;">
        <button type="button" class="btn btn-outline" id="wiz-prev-btn">Previous Step</button>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <button type="button" class="btn btn-outline" id="wiz-save-draft-btn">Save Draft</button>
          <button type="button" class="btn btn-primary" id="wiz-next-btn">Save &amp; Continue</button>
          <button type="submit" class="btn btn-navy" id="wiz-submit-btn" style="display:none;">Submit Application to KSHRA</button>
        </div>
      </div>
    </form>
  </div>
</section>

<script src="/assets/js/wizard.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
