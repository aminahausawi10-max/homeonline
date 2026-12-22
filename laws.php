<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Helpers.php';

$pageTitle = 'Government Tenancy Laws — GidaOnline KSHRA';
$activeNav = 'laws';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">State Tenancy &amp; Housing Regulatory Act (Section 14)</span>
    <h1>Official Kano State Tenancy Laws &amp; Statutory Guidelines</h1>
    <p style="color:#D7E1EC;max-width:740px;margin-bottom:0;">
      Statutory rights, duties, notice periods, and tribunal dispute mechanisms governing all residential leases registered with the <?= e(AUTHORITY_NAME) ?>.
    </p>
  </div>
</section>

<section class="section">
  <div class="container grid-2">
    <div class="panel">
      <span class="eyebrow">Part I — Tenant Duties &amp; Security</span>
      <h2>Statutory Tenant Obligations &amp; Rights</h2>
      <ol style="padding-left:20px;display:flex;flex-direction:column;gap:14px;">
        <li>
          <strong>Mandatory State Tenancy Registration:</strong>
          Every incoming tenant must submit truthful personal NIN, employment/workplace, family, two next-of-kin, and legal guarantor records into the KSHRA registry prior to occupancy.
        </li>
        <li>
          <strong>Timely Rent Payment &amp; Traceable Channels:</strong>
          Rent and the flat ₦10,000 statutory filing fee must be paid and verified through authorized Authority-documented payment channels with verifiable payment references.
        </li>
        <li>
          <strong>Property Maintenance &amp; Routine Sanitation:</strong>
          Tenants are responsible for clean upkeep of interior premises and repairing willful or negligent damage beyond normal wear and tear.
        </li>
        <li>
          <strong>Prohibition of Illegal Subletting:</strong>
          Subletting, assigning, or transferring occupancy to any unregistered third party without written landlord consent and Authority update is strictly prohibited.
        </li>
        <li>
          <strong>Law Enforcement &amp; Guarantor Accountability:</strong>
          Where a tenant commits a criminal offense, causes severe property destruction, or absconds owing rent, KSHRA and Law Enforcement Agencies are legally authorized to trace and hold the registered Legal Guarantor, Relatives, and Workplace accountable.
        </li>
      </ol>
    </div>

    <div class="panel">
      <span class="eyebrow">Part II — Landlord Duties &amp; Protection</span>
      <h2>Statutory Landlord Obligations &amp; Rights</h2>
      <ol style="padding-left:20px;display:flex;flex-direction:column;gap:14px;">
        <li>
          <strong>Mandatory Statutory Notice Periods:</strong>
          Landlords shall not evict a registered tenant without serving written statutory notice of <strong>3 to 6 months</strong> (depending on lease duration) duly logged with the Authority.
        </li>
        <li>
          <strong>Regulated Rent Reviews:</strong>
          Arbitrary mid-tenancy rent increases are unlawful. Any upward rent review at renewal requires prior written notification and filing through the Landlord Portal.
        </li>
        <li>
          <strong>Structural &amp; Major Repairs:</strong>
          The property owner remains legally responsible for major structural maintenance including roofing, perimeter fencing, foundation integrity, and primary water/plumbing lines.
        </li>
        <li>
          <strong>Right to Quiet Enjoyment:</strong>
          Tenants are entitled to peaceful occupancy. Landlords must give reasonable prior notice before routine property inspections, except in verified emergencies.
        </li>
        <li>
          <strong>State Housing Tribunal Resolution:</strong>
          Disputes concerning eviction, caution deposits, or maintenance must be submitted to the State Housing Regulatory Mediation Tribunal prior to civil litigation.
        </li>
      </ol>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="container">
    <div class="panel-muted" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
      <div>
        <h3 style="margin-bottom:4px;">Need to file a tenancy dispute or start registration?</h3>
        <p class="text-small text-muted" style="margin-bottom:0;">Access our online mediation desk or begin your 8-step residency dossier.</p>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <a href="/track.php#complaint" class="btn btn-outline">Report a Dispute</a>
        <a href="/register-tenancy.php" class="btn btn-primary">Register a Tenancy</a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
