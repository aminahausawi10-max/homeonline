<?php
declare(strict_types=1);

$pageTitle = 'Saved Properties — GidaOnline KSHRA';
$activeNav = 'saved';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">Shortlisted Homes</span>
    <h1>Your Saved Verified Properties</h1>
    <p style="color:#D7E1EC;margin-bottom:0;">Properties saved in this browser for quick review, comparison, or tenancy registration.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div id="saved-grid" class="grid-3"></div>
    <div id="saved-empty" class="panel" style="display:none;text-align:center;padding:40px 20px;">
      <h3>No saved properties yet</h3>
      <p class="text-muted">Click <strong>Save</strong> on any property card while browsing to keep it here.</p>
      <a href="/properties.php" class="btn btn-primary">Browse Verified Properties</a>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  const grid = document.getElementById('saved-grid');
  const empty = document.getElementById('saved-empty');
  const ids = window.GidaOnline.getSavedIds();
  if (!ids.length) {
    empty.style.display = 'block';
    return;
  }

  const res = await window.GidaOnline.api('/api/properties.php?ids=' + encodeURIComponent(ids.join(',')));
  if (!res.ok || !res.properties.length) {
    empty.style.display = 'block';
    return;
  }

  grid.innerHTML = res.properties.map((p) => `
    <article class="property-card">
      <div class="property-media">
        <img src="${p.primary_photo}" alt="${p.title}">
        <span class="property-pill-left">${p.property_type}</span>
        <span class="property-pill-right">${p.condition_type}</span>
        <span class="property-pill-area">${p.neighborhood}</span>
      </div>
      <div class="property-body">
        <div class="property-top-row">
          <span class="property-code">${p.registry_code}</span>
          <span class="badge badge-success">Landlord Verified</span>
        </div>
        <h3 class="property-title"><a href="/property.php?id=${p.id}">${p.title}</a></h3>
        <div class="property-specs">
          <span class="property-spec-item">${p.bedrooms} Beds</span>
          <span class="property-spec-item">${p.bathrooms} Baths</span>
          <span class="property-spec-item">${p.landlord_name}</span>
        </div>
        <div class="property-price-row">
          <div>
            <span class="property-rent-label">Annual Rent</span>
            <div class="property-price">${window.GidaOnline.formatNaira(p.annual_rent)}<span>/yr</span></div>
          </div>
          <a href="/property.php?id=${p.id}" class="btn btn-primary btn-sm">View &amp; Rent &rarr;</a>
        </div>
        <div class="property-actions">
          <button type="button" class="btn btn-outline btn-sm" style="flex:1;" data-save-prop="${p.id}">Saved</button>
          <button type="button" class="btn btn-outline btn-sm" style="flex:1;" data-compare-prop="${p.id}">Compare</button>
        </div>
      </div>
    </article>
  `).join('');

  if (window.GidaOnline) {
    window.dispatchEvent(new Event('storage'));
  }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
