<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Helpers.php';

$officer = Auth::requireOfficer();
$role = $officer['role'];
$neighborhoodsMap = kano_neighborhoods();
$propertyTypes = property_types_list();
$conditions = building_conditions_list();

$pageTitle = 'Government Administration Portal — GidaOnline KSHRA';
$activeNav = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;">
    <div>
      <span class="hero-kicker">KSHRA Regulatory Operations Console</span>
      <h1 style="margin-bottom:4px;"><?= e($officer['full_name']) ?></h1>
      <div class="text-small" style="color:#CBD5E1;">
        <?= e($officer['designation']) ?> &middot; Role: <span class="badge badge-gold"><?= e($role) ?></span> &middot; Staff ID: <code><?= e($officer['staff_id']) ?></code>
      </div>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <a href="/index.php" class="btn btn-gold btn-sm">&larr; Public Portal</a>
      <a href="/properties.php" class="btn btn-outline-light btn-sm">Browse Listings</a>
      <a href="/verify.php" class="btn btn-outline-light btn-sm">Public Verify</a>
      <a href="/admin/logout.php" class="btn btn-outline-light btn-sm">Sign Out</a>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="container portal-layout">
    <aside class="portal-sidebar">
      <div style="display:flex;gap:6px;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid var(--border);">
        <a href="/index.php" class="btn btn-outline btn-sm" style="flex:1;">Public Portal</a>
        <a href="/admin/dashboard.php" class="btn btn-primary btn-sm" style="flex:1;">Admin Portal</a>
      </div>
      <?php if (Auth::officerCan($role, 'properties')): ?>
        <button type="button" class="btn btn-gold btn-sm" id="adm-quick-register-btn" style="width:100%;margin-bottom:12px;">
          + Register House &amp; Photos
        </button>
      <?php endif; ?>
      <div class="portal-nav" role="tablist">
        <button type="button" class="is-active" data-adm-tab="overview">1. Overview</button>
        <?php if (Auth::officerCan($role, 'properties')): ?>
          <button type="button" data-adm-tab="properties">2. Property Management</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'landlords')): ?>
          <button type="button" data-adm-tab="landlords">3. Landlords &amp; Enquiries</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'applications')): ?>
          <button type="button" data-adm-tab="applications">4. Tenant Applications</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'payments')): ?>
          <button type="button" data-adm-tab="payments">5. Payment Verification</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'approvals')): ?>
          <button type="button" data-adm-tab="approvals">6. Registration Approval</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'certificates')): ?>
          <button type="button" data-adm-tab="certificates">7. Certificate Management</button>
        <?php endif; ?>
        <button type="button" data-adm-tab="qr">8. QR Verification</button>
        <?php if (Auth::officerCan($role, 'complaints')): ?>
          <button type="button" data-adm-tab="complaints">9. Complaint Management</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'reports')): ?>
          <button type="button" data-adm-tab="reports">10. Reports &amp; Analytics</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'audit_logs')): ?>
          <button type="button" data-adm-tab="audit">11. Audit Logs</button>
        <?php endif; ?>
        <?php if (Auth::officerCan($role, 'officers')): ?>
          <button type="button" data-adm-tab="officers">12. Officer Accounts</button>
        <?php endif; ?>
        <button type="button" data-adm-tab="users">13. Registered Users</button>
        <button type="button" data-adm-tab="taxes">14. Taxes &amp; Gov. Charges</button>
      </div>
    </aside>

    <div>
      <div id="adm-alert"></div>

      <!-- 1. OVERVIEW -->
      <div class="adm-pane" data-adm-pane="overview">
        <div class="grid-4" id="adm-kpi-grid" style="margin-bottom:24px;"></div>
        <div class="panel">
          <h2>Neighborhood Registry Distribution</h2>
          <div id="adm-overview-table">Loading overview...</div>
        </div>
      </div>

      <!-- 2. PROPERTY MANAGEMENT & HOUSE REGISTRATION -->
      <div class="adm-pane" data-adm-pane="properties" style="display:none;">
        <div class="panel" style="margin-bottom:20px;">
          <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;">
            <div>
              <h2 style="margin-bottom:2px;">Property Registration, Location, Pricing &amp; Photos</h2>
              <p class="text-small text-muted" style="margin-bottom:0;">Register houses directly into the central registry, set location &amp; pricing, and upload exterior/interior room photos.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" class="btn btn-primary btn-sm" id="adm-toggle-house-form">+ Register New House</button>
              <a href="/properties.php" target="_blank" class="btn btn-outline btn-sm">View Public Directory</a>
            </div>
          </div>

          <!-- REGISTER / EDIT HOUSE PANEL -->
          <div id="adm-house-panel" class="panel-muted" style="display:none;margin-bottom:20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
              <h3 id="adm-house-form-title" style="margin-bottom:0;">Register a New House</h3>
              <button type="button" class="btn btn-outline btn-sm" id="adm-close-house-form">Close Form</button>
            </div>

            <form id="adm-house-form" enctype="multipart/form-data">
              <input type="hidden" name="action" id="adm-house-action" value="admin_create_property">
              <input type="hidden" name="property_id" id="adm-house-id" value="">

              <div class="panel" style="margin-bottom:16px;padding:16px;">
                <h4 style="font-size:0.92rem;margin-bottom:10px;color:var(--green);">1. Landlord / Property Owner</h4>
                <div class="form-grid">
                  <div class="form-group">
                    <label for="ah-landlord">Assign Owner / Landlord <span class="required-mark">*</span></label>
                    <select id="ah-landlord" name="landlord_id" class="form-control" required>
                      <option value="">Loading landlords...</option>
                    </select>
                  </div>
                </div>
                <div id="ah-new-landlord-fields" class="form-grid" style="display:none;margin-top:12px;">
                  <div class="form-group">
                    <label for="ah-ll-name">New Owner Full Name <span class="required-mark">*</span></label>
                    <input type="text" id="ah-ll-name" name="new_landlord_name" class="form-control">
                  </div>
                  <div class="form-group">
                    <label for="ah-ll-phone">Owner Phone <span class="required-mark">*</span></label>
                    <input type="tel" id="ah-ll-phone" name="new_landlord_phone" class="form-control">
                  </div>
                  <div class="form-group">
                    <label for="ah-ll-email">Owner Email <span class="required-mark">*</span></label>
                    <input type="email" id="ah-ll-email" name="new_landlord_email" class="form-control">
                  </div>
                  <div class="form-group">
                    <label for="ah-ll-nin">Owner 11-Digit NIN <span class="required-mark">*</span></label>
                    <input type="text" id="ah-ll-nin" name="new_landlord_nin" class="form-control" maxlength="11">
                  </div>
                </div>
              </div>

              <div class="panel" style="margin-bottom:16px;padding:16px;">
                <h4 style="font-size:0.92rem;margin-bottom:10px;color:var(--green);">2. House Location &amp; Map Coordinates</h4>
                <div class="form-grid">
                  <div class="form-group">
                    <label for="ah-neighborhood">Neighborhood / Area <span class="required-mark">*</span></label>
                    <select id="ah-neighborhood" name="neighborhood" class="form-control" required>
                      <?php foreach ($neighborhoodsMap as $area => $coords): ?>
                        <option value="<?= e($area) ?>" data-lat="<?= e((string)$coords['lat']) ?>" data-lng="<?= e((string)$coords['lng']) ?>"><?= e($area) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="ah-street">Full Street / Plot Address <span class="required-mark">*</span></label>
                    <input type="text" id="ah-street" name="street_address" class="form-control" required placeholder="e.g. Plot 22 Race Course Road, Nassarawa GRA, Kano">
                  </div>
                  <div class="form-group">
                    <label for="ah-lat">Latitude (Auto-filled or Custom)</label>
                    <input type="number" step="0.0001" id="ah-lat" name="latitude" class="form-control" value="11.9972">
                  </div>
                  <div class="form-group">
                    <label for="ah-lng">Longitude (Auto-filled or Custom)</label>
                    <input type="number" step="0.0001" id="ah-lng" name="longitude" class="form-control" value="8.5495">
                  </div>
                </div>
              </div>

              <div class="panel" style="margin-bottom:16px;padding:16px;">
                <h4 style="font-size:0.92rem;margin-bottom:10px;color:var(--green);">3. House Specifications, Pricing &amp; Status</h4>
                <div class="form-grid">
                  <div class="form-group">
                    <label for="ah-title">Property Listing Title <span class="required-mark">*</span></label>
                    <input type="text" id="ah-title" name="title" class="form-control" required placeholder="e.g. Modern 3 Bedroom Bungalow with Borehole">
                  </div>
                  <div class="form-group">
                    <label for="ah-type">Property Type <span class="required-mark">*</span></label>
                    <select id="ah-type" name="property_type" class="form-control" required>
                      <?php foreach ($propertyTypes as $t): ?>
                        <option value="<?= e($t) ?>"><?= e($t) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="ah-beds">Bedrooms <span class="required-mark">*</span></label>
                    <input type="number" id="ah-beds" name="bedrooms" class="form-control" min="1" max="30" value="3" required>
                  </div>
                  <div class="form-group">
                    <label for="ah-baths">Bathrooms <span class="required-mark">*</span></label>
                    <input type="number" id="ah-baths" name="bathrooms" class="form-control" min="1" max="30" value="3" required>
                  </div>
                  <div class="form-group">
                    <label for="ah-cond">Building Condition <span class="required-mark">*</span></label>
                    <select id="ah-cond" name="condition_type" class="form-control" required>
                      <?php foreach ($conditions as $c): ?>
                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="ah-rent">Annual Rent (₦) <span class="required-mark">*</span></label>
                    <input type="number" id="ah-rent" name="annual_rent" class="form-control" min="10000" step="5000" required placeholder="e.g. 650000">
                  </div>
                  <div class="form-group">
                    <label for="ah-caution">Caution Deposit (₦)</label>
                    <input type="number" id="ah-caution" name="caution_deposit" class="form-control" min="0" value="50000">
                  </div>
                  <div class="form-group">
                    <label for="ah-service">Annual Service Charge (₦)</label>
                    <input type="number" id="ah-service" name="service_charge" class="form-control" min="0" value="15000">
                  </div>
                  <div class="form-group">
                    <label for="ah-ver">KSHRA Verification Status</label>
                    <select id="ah-ver" name="verification_status" class="form-control">
                      <option value="verified" selected>Verified (Publish to Public)</option>
                      <option value="pending">Pending Inspection</option>
                      <option value="rejected">Rejected</option>
                      <option value="suspended">Suspended</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label for="ah-list">Listing Availability</label>
                    <select id="ah-list" name="listing_status" class="form-control">
                      <option value="active" selected>Active</option>
                      <option value="inactive">Inactive</option>
                      <option value="rented">Rented</option>
                    </select>
                  </div>
                </div>

                <div class="form-group" style="margin-top:12px;">
                  <label for="ah-amenities">Amenities &amp; Utilities (comma-separated)</label>
                  <input type="text" id="ah-amenities" name="amenities" class="form-control" placeholder="e.g. Borehole, Solar Inverter, Paved Compound, Prepaid Meter, POP Ceiling">
                </div>
                <div class="form-group" style="margin-top:12px;">
                  <label for="ah-desc">Full House Description <span class="required-mark">*</span></label>
                  <textarea id="ah-desc" name="description" class="form-control" required placeholder="Describe room sizes, water supply, security, nearby landmarks, and building finishes..."></textarea>
                </div>
                <label style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;font-weight:600;font-size:0.88rem;cursor:pointer;">
                  <input type="checkbox" id="ah-featured" name="is_featured" value="1" checked> Feature this house on the Public Homepage
                </label>
              </div>

              <div class="panel" style="margin-bottom:16px;padding:16px;">
                <h4 style="font-size:0.92rem;margin-bottom:4px;color:var(--green);">4. Upload House Pictures (Exterior, Inside &amp; Parts of the House)</h4>
                <p class="text-small text-muted" style="margin-bottom:14px;">Select one or more JPEG, PNG, or WebP images (max 5 MB each) for each part of the house. Photos preserve their natural aspect ratio.</p>

                <div class="grid-3" style="gap:14px;">
                  <div class="panel-muted" style="padding:12px;">
                    <label for="ph-exterior" style="font-weight:700;font-size:0.84rem;display:block;margin-bottom:6px;">Exterior / Front View</label>
                    <input type="file" id="ph-exterior" name="photo_exterior[]" accept="image/jpeg,image/png,image/webp" multiple class="adm-photo-input" data-preview="prev-exterior">
                    <div id="prev-exterior" class="adm-photo-preview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                  </div>
                  <div class="panel-muted" style="padding:12px;">
                    <label for="ph-interior" style="font-weight:700;font-size:0.84rem;display:block;margin-bottom:6px;">Inside / Living Room</label>
                    <input type="file" id="ph-interior" name="photo_interior[]" accept="image/jpeg,image/png,image/webp" multiple class="adm-photo-input" data-preview="prev-interior">
                    <div id="prev-interior" class="adm-photo-preview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                  </div>
                  <div class="panel-muted" style="padding:12px;">
                    <label for="ph-bedroom" style="font-weight:700;font-size:0.84rem;display:block;margin-bottom:6px;">Bedrooms</label>
                    <input type="file" id="ph-bedroom" name="photo_bedroom[]" accept="image/jpeg,image/png,image/webp" multiple class="adm-photo-input" data-preview="prev-bedroom">
                    <div id="prev-bedroom" class="adm-photo-preview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                  </div>
                  <div class="panel-muted" style="padding:12px;">
                    <label for="ph-kitchen" style="font-weight:700;font-size:0.84rem;display:block;margin-bottom:6px;">Kitchen &amp; Dining</label>
                    <input type="file" id="ph-kitchen" name="photo_kitchen[]" accept="image/jpeg,image/png,image/webp" multiple class="adm-photo-input" data-preview="prev-kitchen">
                    <div id="prev-kitchen" class="adm-photo-preview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                  </div>
                  <div class="panel-muted" style="padding:12px;">
                    <label for="ph-bathroom" style="font-weight:700;font-size:0.84rem;display:block;margin-bottom:6px;">Bathrooms &amp; Toilets</label>
                    <input type="file" id="ph-bathroom" name="photo_bathroom[]" accept="image/jpeg,image/png,image/webp" multiple class="adm-photo-input" data-preview="prev-bathroom">
                    <div id="prev-bathroom" class="adm-photo-preview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                  </div>
                  <div class="panel-muted" style="padding:12px;">
                    <label for="ph-compound" style="font-weight:700;font-size:0.84rem;display:block;margin-bottom:6px;">Compound, Gate &amp; Utilities</label>
                    <input type="file" id="ph-compound" name="photo_compound[]" accept="image/jpeg,image/png,image/webp" multiple class="adm-photo-input" data-preview="prev-compound">
                    <div id="prev-compound" class="adm-photo-preview" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
                  </div>
                </div>
              </div>

              <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Save House &amp; Upload Photos</button>
                <button type="button" class="btn btn-outline" id="adm-reset-house-form">Reset Form</button>
              </div>
            </form>
          </div>

          <!-- EXISTING HOUSE GALLERY / PHOTO MANAGER -->
          <div id="adm-photo-manager" class="panel-muted" style="display:none;margin-bottom:20px;"></div>

          <div id="adm-properties-table">Loading properties...</div>
        </div>
      </div>

      <!-- 3. LANDLORDS & ENQUIRIES (CONSOLIDATED IN ADMIN) -->
      <div class="adm-pane" data-adm-pane="landlords" style="display:none;">
        <div class="panel" style="margin-bottom:20px;">
          <h2>Register a New Landlord / Property Owner</h2>
          <p class="text-small text-muted">All landlord onboarding, identity KYC, and property ownership records are managed directly within the KSHRA Admin Console.</p>
          <form id="adm-landlord-form" class="form-grid">
            <div class="form-group">
              <label for="all-name">Full Legal Name <span class="required-mark">*</span></label>
              <input type="text" id="all-name" name="full_name" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="all-phone">Phone Number <span class="required-mark">*</span></label>
              <input type="tel" id="all-phone" name="phone" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="all-email">Email Address <span class="required-mark">*</span></label>
              <input type="email" id="all-email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="all-nin">11-Digit NIN <span class="required-mark">*</span></label>
              <input type="text" id="all-nin" name="nin" class="form-control" maxlength="11" required>
            </div>
            <div class="form-group">
              <label for="all-addr">Residential / Office Address <span class="required-mark">*</span></label>
              <input type="text" id="all-addr" name="residential_address" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="all-ver">Verification Status</label>
              <select id="all-ver" name="verification_status" class="form-control">
                <option value="verified" selected>Verified</option>
                <option value="pending">Pending KYC</option>
              </select>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
              <button type="submit" class="btn btn-primary">Register Landlord</button>
            </div>
          </form>
        </div>

        <div class="panel" style="margin-bottom:20px;">
          <h2>Landlord Identity &amp; KYC Registry</h2>
          <div id="adm-landlords-table"></div>
        </div>

        <div class="panel">
          <h2>Prospective Tenant Property Enquiries</h2>
          <p class="text-small text-muted">Respond to inspection requests submitted on public property pages.</p>
          <div id="adm-enquiries-list">Loading enquiries...</div>
        </div>
      </div>

      <!-- 4. TENANT APPLICATIONS (FULL RESTRICTED DOSSIERS) -->
      <div class="adm-pane" data-adm-pane="applications" style="display:none;">
        <div class="panel">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
            <h2 style="margin-bottom:0;">Tenant Applications &amp; Surety Dossiers</h2>
            <input type="text" id="adm-app-search" class="form-control" style="max-width:300px;" placeholder="Search Name, Tracking ID, NIN...">
          </div>
          <div id="adm-applications-table"></div>
          <div id="adm-dossier-panel" class="panel-muted" style="display:none;margin-top:20px;"></div>
        </div>
      </div>

      <!-- 5. PAYMENT VERIFICATION -->
      <div class="adm-pane" data-adm-pane="payments" style="display:none;">
        <div class="panel" style="margin-bottom:20px;">
          <h2>Citizen Property Transactions &amp; Tax Payments</h2>
          <div id="adm-user-txns-table">Loading transactions...</div>
        </div>
        <div class="panel">
          <h2>Tenancy Registration Fee Reconciliation</h2>
          <p class="text-small text-muted">Verify Paystack or Treasury invoice receipts before applications proceed to official Registrar approval.</p>
          <div id="adm-payments-table"></div>
        </div>
      </div>

      <!-- 6. REGISTRATION APPROVAL -->
      <div class="adm-pane" data-adm-pane="approvals" style="display:none;">
        <div class="panel">
          <h2>Tenancy Registration Approval Queue</h2>
          <div id="adm-approvals-table"></div>
        </div>
      </div>

      <!-- 7. CERTIFICATE MANAGEMENT -->
      <div class="adm-pane" data-adm-pane="certificates" style="display:none;">
        <div class="panel">
          <h2>Official Certificate Issuance &amp; Revocation</h2>
          <div id="adm-certificates-table"></div>
        </div>
      </div>

      <!-- 8. QR VERIFICATION -->
      <div class="adm-pane" data-adm-pane="qr" style="display:none;">
        <div class="panel">
          <h2>Officer QR &amp; Tracking ID Verification Lookup</h2>
          <form id="adm-qr-form" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
            <input type="text" id="adm-qr-input" class="form-control" style="flex:1;min-width:220px;" placeholder="Enter Tracking ID e.g. STHR-2026-4410" required>
            <button type="submit" class="btn btn-navy">Verify Record</button>
          </form>
          <div id="adm-qr-result"></div>
        </div>
      </div>

      <!-- 9. COMPLAINT MANAGEMENT -->
      <div class="adm-pane" data-adm-pane="complaints" style="display:none;">
        <div class="panel">
          <h2>Citizen Complaints &amp; Tribunal Mediation</h2>
          <div id="adm-complaints-list"></div>
        </div>
      </div>

      <!-- 10. REPORTS & ANALYTICS -->
      <div class="adm-pane" data-adm-pane="reports" style="display:none;">
        <div class="panel">
          <h2>Reports, Analytics &amp; Database Backups</h2>
          <p class="text-small text-muted">Export verified registry datasets for audit or backup procedures.</p>
          <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
            <a href="/api/backup.php?type=csv" class="btn btn-primary btn-sm">Download CSV Tenancy Report</a>
            <?php if (Auth::officerCan($role, 'backup')): ?>
              <a href="/api/backup.php?type=sqlite" class="btn btn-navy btn-sm">Download Atomic SQLite Backup</a>
            <?php endif; ?>
          </div>
          <div id="adm-reports-table"></div>
        </div>
      </div>

      <!-- 11. AUDIT LOGS -->
      <div class="adm-pane" data-adm-pane="audit" style="display:none;">
        <div class="panel">
          <h2>Immutable Authority Audit Trail</h2>
          <div id="adm-audit-table"></div>
        </div>
      </div>

      <!-- 12. OFFICER ACCOUNT MANAGEMENT -->
      <div class="adm-pane" data-adm-pane="officers" style="display:none;">
        <div class="panel" style="margin-bottom:20px;">
          <h2>Create New Authority Officer Account</h2>
          <form id="adm-officer-form" class="form-grid">
            <div class="form-group">
              <label for="off-staff">Staff ID</label>
              <input type="text" id="off-staff" name="staff_id" class="form-control" required placeholder="e.g. KSHRA-OFF-005">
            </div>
            <div class="form-group">
              <label for="off-name">Full Name</label>
              <input type="text" id="off-name" name="full_name" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="off-email">Staff Email</label>
              <input type="email" id="off-email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="off-phone">Phone</label>
              <input type="tel" id="off-phone" name="phone" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="off-role">Role</label>
              <select id="off-role" name="role" class="form-control">
                <option value="registrar">State Registrar</option>
                <option value="compliance_officer">Compliance Officer</option>
                <option value="finance_officer">Finance Officer</option>
                <option value="super_admin">Super Admin</option>
              </select>
            </div>
            <div class="form-group">
              <label for="off-desig">Designation</label>
              <input type="text" id="off-desig" name="designation" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="off-pass">Initial Password</label>
              <input type="password" id="off-pass" name="password" class="form-control" minlength="8" required>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
              <button type="submit" class="btn btn-primary">Create Officer Account</button>
            </div>
          </form>
        </div>

        <div class="panel">
          <h2>Active &amp; Suspended Officer Accounts</h2>
          <div id="adm-officers-table"></div>
        </div>
      </div>

      <!-- 13. REGISTERED USERS -->
      <div class="adm-pane" data-adm-pane="users" style="display:none;">
        <div class="panel">
          <h2>Registered Citizens &amp; User IDs</h2>
          <p class="text-small text-muted">All users registered on the GidaOnline portal with their unique <code>GDO-2026-XXXXXX</code> IDs.</p>
          <div id="adm-users-table">Loading registered users...</div>
        </div>
      </div>

      <!-- 14. TAXES & GOVERNMENT CHARGES -->
      <div class="adm-pane" data-adm-pane="taxes" style="display:none;">
        <div class="panel" style="margin-bottom:20px;">
          <h2>Configure Government Taxes &amp; Regulatory Charges</h2>
          <p class="text-small text-muted">Add or update official Local Government, State Housing, or statutory charges displayed on property payment breakdowns.</p>
          <form id="adm-tax-form" class="form-grid">
            <div class="form-group">
              <label for="tx-name">Tax / Charge Name <span class="required-mark">*</span></label>
              <input type="text" id="tx-name" name="name" class="form-control" required placeholder="e.g. LGA Tenement Charge">
            </div>
            <div class="form-group">
              <label for="tx-auth">Receiving Authority <span class="required-mark">*</span></label>
              <input type="text" id="tx-auth" name="authority_name" class="form-control" required placeholder="e.g. Nassarawa Local Government">
            </div>
            <div class="form-group">
              <label for="tx-type">Charge Type <span class="required-mark">*</span></label>
              <select id="tx-type" name="charge_type" class="form-control">
                <option value="flat">Flat Amount (₦)</option>
                <option value="percentage">Percentage (%)</option>
              </select>
            </div>
            <div class="form-group">
              <label for="tx-amt">Amount (₦) or Rate (%) <span class="required-mark">*</span></label>
              <input type="number" step="0.01" min="0" id="tx-amt" name="amount_or_rate" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="tx-applies">Applies To</label>
              <select id="tx-applies" name="applies_to" class="form-control">
                <option value="both">Both Rent &amp; Purchase</option>
                <option value="rent">Rent Only</option>
                <option value="purchase">Purchase Only</option>
              </select>
            </div>
            <div class="form-group">
              <label for="tx-url">Official Payment Portal URL (Optional)</label>
              <input type="url" id="tx-url" name="payment_portal_url" class="form-control" placeholder="https://...">
            </div>
            <div class="form-group" style="grid-column:1 / -1;">
              <label for="tx-desc">Clear Description for Citizen <span class="required-mark">*</span></label>
              <input type="text" id="tx-desc" name="description" class="form-control" required placeholder="Explain what this charge covers and which authority receives it...">
            </div>
            <div class="form-group">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" checked> Active on Public Payment Breakdown
              </label>
            </div>
            <div class="form-group" style="justify-content:flex-end;">
              <button type="submit" class="btn btn-primary">Save Tax / Charge Rule</button>
            </div>
          </form>
        </div>

        <div class="panel">
          <h2>Configured Government Taxes &amp; Charges</h2>
          <div id="adm-taxes-table">Loading tax rules...</div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="/assets/js/admin.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
