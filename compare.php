<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
$pageTitle = 'Compare Properties — GidaOnline KSHRA';
$activeNav = 'properties';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">Side-by-Side Housing Evaluation</span>
    <h1>Compare Verified Rental Properties</h1>
    <p style="color:#D7E1EC;margin-bottom:0;">Evaluate up to 3 shortlisted properties across annual rent, condition, rooms, and statutory fees.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div id="compare-container" class="panel">Loading selected properties for comparison...</div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  const container = document.getElementById('compare-container');
  const ids = window.GidaOnline.getCompareIds();
  if (!ids.length) {
    container.innerHTML = '<h3>No properties selected for comparison</h3><p class="text-muted">Browse our verified directory and click <strong>Compare</strong> on up to 3 properties.</p><a href="/properties.php" class="btn btn-primary">Browse Properties</a>';
    return;
  }

  const res = await window.GidaOnline.api('/api/properties.php?ids=' + encodeURIComponent(ids.join(',')));
  if (!res.ok || !res.properties.length) {
    container.innerHTML = '<p>Unable to load selected properties.</p>';
    return;
  }

  const props = res.properties;
  const rows = [
    ['Registry Code', (p) => `<strong>${p.registry_code}</strong>`],
    ['Neighborhood', (p) => p.neighborhood],
    ['Property Type', (p) => p.property_type],
    ['Condition', (p) => p.condition_type],
    ['Bedrooms / Baths', (p) => `${p.bedrooms} Beds / ${p.bathrooms} Baths`],
    ['Annual Rent', (p) => `<strong>${window.GidaOnline.formatNaira(p.annual_rent)}</strong>`],
    ['Caution Deposit', (p) => window.GidaOnline.formatNaira(p.caution_deposit)],
    ['Service Charge', (p) => window.GidaOnline.formatNaira(p.service_charge)],
    ['KSHRA Reg. Fee', () => '₦10,000'],
    ['Verified Landlord', (p) => p.landlord_name],
    ['Action', (p) => `<a href="/property.php?id=${p.id}" class="btn btn-navy btn-sm">View &amp; Rent</a>`],
  ];

  let html = '<div class="table-wrap"><table class="data-table"><thead><tr><th>Attribute</th>';
  props.forEach((p) => {
    html += `<th><img src="${p.primary_photo}" alt="${p.title}" style="max-width:180px;max-height:130px;width:auto;height:auto;object-fit:contain;border-radius:4px;margin-bottom:8px;"><div>${p.title}</div></th>`;
  });
  html += '</tr></thead><tbody>';

  rows.forEach(([label, fn]) => {
    html += `<tr><td><strong>${label}</strong></td>`;
    props.forEach((p) => {
      html += `<td>${fn(p)}</td>`;
    });
    html += '</tr>';
  });

  html += '</tbody></table></div><div style="margin-top:16px;display:flex;gap:10px;"><button class="btn btn-outline" id="clear-compare-page">Clear Comparison</button><a href="/properties.php" class="btn btn-primary">Browse More Properties</a></div>';
  container.innerHTML = html;

  document.getElementById('clear-compare-page').addEventListener('click', () => {
    window.GidaOnline.clearCompare();
    location.reload();
  });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
