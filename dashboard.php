<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Helpers.php';

$user = Auth::requireUser();
$statesLgas = nigerian_states_lgas();
$propertyTypes = array_unique(array_merge(property_types_list(), ['Apartment', 'Bungalow', 'Flat', 'Commercial Property']));

$pageTitle = 'Property Search Dashboard — GidaOnline';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm" style="padding-bottom:12px;">
  <div class="container">
    <!-- DIGITAL CITIZEN ID CARD -->
    <div class="hero-card" style="padding:24px 28px;">
      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:20px;">
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
          <div style="width:92px;height:106px;border-radius:10px;border:2px solid #FBBF24;background:#0F172A;overflow:hidden;display:grid;place-items:center;flex-shrink:0;">
            <?php if (!empty($user['photo_path'])): ?>
              <img id="dash-id-photo" src="<?= e($user['photo_path']) ?>" alt="<?= e($user['full_name']) ?>" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
              <img id="dash-id-photo" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover;">
              <span id="dash-id-placeholder" style="color:#94A3B8;font-size:0.72rem;text-align:center;padding:6px;">No ID Photo</span>
            <?php endif; ?>
          </div>
          <div>
            <span class="hero-kicker" style="margin-bottom:8px;">KSHRA Digital Citizen ID</span>
            <h1 style="font-size:1.55rem;margin-bottom:4px;"><?= e($user['full_name']) ?></h1>
            <div style="font-size:0.95rem;color:#FDE68A;font-weight:700;margin-bottom:4px;">
              ID: <?= e($user['user_code']) ?>
            </div>
            <div style="font-size:0.84rem;color:#CBD5E1;">
              <?= e($user['lga']) ?>, <?= e($user['state']) ?> State &middot; NIN: <?= e(substr($user['nin'], 0, 3) . '*****' . substr($user['nin'], -3)) ?> &middot; <span class="badge badge-success">Active</span>
            </div>
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;">
          <label class="btn btn-gold btn-sm" style="cursor:pointer;">
            Upload / Change ID Photo (Gallery)
            <input type="file" id="dash-photo-upload" accept="image/*" style="display:none;">
          </label>
          <a href="/account.php" class="btn btn-outline-light btn-sm">View Full ID &amp; Records</a>
          <span id="dash-photo-status" class="text-small" style="color:#FDE68A;"></span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="container">
    <div class="panel" style="margin-bottom:24px;">
      <div style="margin-bottom:16px;">
        <h2 style="margin-bottom:4px;">Find Verified Properties</h2>
        <p class="text-small text-muted" style="margin-bottom:0;">Search genuine listings uploaded and verified by KSHRA Administrators.</p>
      </div>

      <form id="dashboard-search-form" class="form-grid" aria-label="Property search">
        <div class="form-group">
          <label for="ds-state">State</label>
          <select id="ds-state" name="state" class="form-control">
            <option value="">All States</option>
            <?php foreach ($statesLgas as $st => $lgas): ?>
              <option value="<?= e($st) ?>" <?= $st === $user['state'] ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="ds-lga">Local Government Area (LGA)</label>
          <select id="ds-lga" name="lga" class="form-control">
            <option value="">All LGAs</option>
          </select>
        </div>

        <div class="form-group">
          <label for="ds-town">Town / Specific Location</label>
          <input type="text" id="ds-town" name="town" class="form-control" placeholder="e.g. Nassarawa GRA, Tarauni">
        </div>

        <div class="form-group">
          <label for="ds-type">Property Type</label>
          <select id="ds-type" name="property_type" class="form-control">
            <option value="">All Property Types</option>
            <?php foreach ($propertyTypes as $t): ?>
              <option value="<?= e($t) ?>"><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="ds-option">Rent or Purchase</label>
          <select id="ds-option" name="listing_option" class="form-control">
            <option value="">Rent or Purchase</option>
            <option value="rent">For Rent</option>
            <option value="purchase">For Purchase</option>
          </select>
        </div>

        <div class="form-group">
          <label for="ds-beds">Min. Bedrooms</label>
          <select id="ds-beds" name="bedrooms" class="form-control">
            <option value="">Any Bedrooms</option>
            <option value="1">1+ Bedroom</option>
            <option value="2">2+ Bedrooms</option>
            <option value="3">3+ Bedrooms</option>
            <option value="4">4+ Bedrooms</option>
          </select>
        </div>

        <div class="form-group">
          <label for="ds-baths">Min. Bathrooms</label>
          <select id="ds-baths" name="bathrooms" class="form-control">
            <option value="">Any Bathrooms</option>
            <option value="1">1+ Bathroom</option>
            <option value="2">2+ Bathrooms</option>
            <option value="3">3+ Bathrooms</option>
          </select>
        </div>

        <div class="form-group">
          <label for="ds-min">Min Budget (₦)</label>
          <input type="number" id="ds-min" name="min_rent" class="form-control" min="0" step="10000" placeholder="e.g. 100000">
        </div>

        <div class="form-group">
          <label for="ds-max">Max Budget (₦)</label>
          <input type="number" id="ds-max" name="max_rent" class="form-control" min="0" step="10000" placeholder="e.g. 1000000">
        </div>

        <div class="form-group">
          <label for="ds-q">Additional Preferences</label>
          <input type="text" id="ds-q" name="q" class="form-control" placeholder="e.g. Borehole, Solar, Paved">
        </div>

        <div class="form-group" style="justify-content:flex-end;flex-direction:row;align-items:flex-end;gap:8px;">
          <button type="submit" class="btn btn-primary" style="flex:1;min-height:42px;">SEARCH PROPERTIES</button>
          <button type="button" id="ds-reset-btn" class="btn btn-outline" style="min-height:42px;">Reset</button>
        </div>
      </form>
    </div>

    <div id="ds-summary" class="text-small" style="font-weight:700;color:var(--navy);margin-bottom:14px;">
      Loading verified properties...
    </div>

    <div id="ds-loading" class="panel" style="display:none;text-align:center;">
      Searching KSHRA verified property registry...
    </div>

    <div id="ds-grid" class="grid-3"></div>

    <div id="ds-empty" class="panel" style="display:none;text-align:center;padding:40px 20px;">
      <h3>No properties match your search criteria</h3>
      <p class="text-muted">Try adjusting your location, property type, or budget range.</p>
      <button type="button" id="ds-empty-reset" class="btn btn-outline">Show All Verified Properties</button>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const statesLgas = <?= json_encode($statesLgas, JSON_UNESCAPED_UNICODE) ?>;
  const stateSel = document.getElementById('ds-state');
  const lgaSel = document.getElementById('ds-lga');

  function updateLgas() {
    const lgas = statesLgas[stateSel.value] || [];
    lgaSel.innerHTML = '<option value="">All LGAs</option>' + lgas.map((l) => `<option value="${l}">${l}</option>`).join('');
  }
  stateSel.addEventListener('change', updateLgas);
  updateLgas();

  const form = document.getElementById('dashboard-search-form');
  const grid = document.getElementById('ds-grid');
  const loading = document.getElementById('ds-loading');
  const empty = document.getElementById('ds-empty');
  const summary = document.getElementById('ds-summary');

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  async function runSearch(saveSearch = false) {
    const fd = new FormData(form);
    const params = new URLSearchParams();
    for (const [k, v] of fd.entries()) {
      if (String(v).trim() !== '') params.set(k, String(v).trim());
    }
    if (saveSearch) params.set('save_search', '1');

    loading.style.display = 'block';
    grid.innerHTML = '';
    empty.style.display = 'none';

    const res = await window.GidaOnline.api('/api/properties.php?' + params.toString());
    loading.style.display = 'none';

    if (!res.ok) {
      summary.textContent = 'Unable to load properties.';
      return;
    }

    const props = res.properties || [];
    summary.textContent = `Showing ${props.length} of ${res.total} verified properties`;

    if (!props.length) {
      empty.style.display = 'block';
      return;
    }

    grid.innerHTML = props.map((p) => `
      <article class="property-card">
        <div class="property-media">
          <img src="${esc(p.primary_photo)}" alt="${esc(p.title)}" loading="lazy">
          <span class="property-pill-left">${esc(p.property_type)}</span>
          <span class="property-pill-right">${esc(p.listing_option === 'purchase' ? 'For Sale' : 'For Rent')}</span>
          <span class="property-pill-area">${esc(p.town || p.neighborhood)}, ${esc(p.state || 'Kano')}</span>
        </div>
        <div class="property-body">
          <div class="property-top-row">
            <span class="property-code">${esc(p.registry_code)}</span>
            <span class="badge badge-success">Verified</span>
          </div>
          <h3 class="property-title"><a href="/property.php?id=${Number(p.id)}">${esc(p.title)}</a></h3>
          <p class="text-small text-muted" style="margin-bottom:10px;">
            ${esc(p.street_address)}<br>
            ${esc((p.description || '').slice(0, 95))}${(p.description || '').length > 95 ? '...' : ''}
          </p>
          <div class="property-specs">
            <span class="property-spec-item">${Number(p.bedrooms)} Beds</span>
            <span class="property-spec-item">${Number(p.bathrooms)} Baths</span>
            <span class="property-spec-item">Owner: ${esc(p.landlord_name)}</span>
          </div>
          <div class="property-price-row">
            <div>
              <span class="property-rent-label">${p.listing_option === 'purchase' ? 'Purchase Price' : 'Annual Rent'}</span>
              <div class="property-price">${window.GidaOnline.formatNaira(p.annual_rent)}</div>
            </div>
            <a href="/property.php?id=${Number(p.id)}" class="btn btn-primary btn-sm">VIEW DETAILS &rarr;</a>
          </div>
        </div>
      </article>
    `).join('');
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    runSearch(true);
  });

  document.getElementById('ds-reset-btn').addEventListener('click', () => {
    form.reset();
    updateLgas();
    runSearch(false);
  });
  document.getElementById('ds-empty-reset').addEventListener('click', () => {
    form.reset();
    updateLgas();
    runSearch(false);
  });

  runSearch(false);

  const photoInput = document.getElementById('dash-photo-upload');
  if (photoInput) {
    photoInput.addEventListener('change', async (e) => {
      const file = e.target.files[0];
      if (!file) return;
      const status = document.getElementById('dash-photo-status');
      status.textContent = 'Uploading...';
      const fd = new FormData();
      fd.append('user_photo', file);
      const res = await window.GidaOnline.api('/api/user_profile.php', { method: 'POST', body: fd });
      if (res.ok) {
        const img = document.getElementById('dash-id-photo');
        img.src = res.photo_path;
        img.style.display = 'block';
        const ph = document.getElementById('dash-id-placeholder');
        if (ph) ph.style.display = 'none';
        status.textContent = 'ID photo updated!';
      } else {
        status.textContent = res.error || 'Upload failed.';
      }
    });
  }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
