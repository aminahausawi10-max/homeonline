(function () {
  const form = document.getElementById('discovery-filter-form');
  const grid = document.getElementById('discovery-grid');
  const loading = document.getElementById('discovery-loading');
  const empty = document.getElementById('discovery-empty');
  const summary = document.getElementById('results-summary');
  const pagination = document.getElementById('discovery-pagination');
  const mapPanel = document.getElementById('map-panel');
  const mapCanvas = document.getElementById('kano-map-canvas');
  const mapPinCount = document.getElementById('map-pin-count');
  const toggleMapBtn = document.getElementById('toggle-map-btn');

  let currentPage = 1;
  let lastProperties = [];

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  async function loadProperties(page = 1) {
    currentPage = page;
    const fd = new FormData(form);
    const params = new URLSearchParams();
    for (const [k, v] of fd.entries()) {
      if (String(v).trim() !== '') params.set(k, String(v).trim());
    }
    params.set('page', String(page));

    loading.style.display = 'block';
    grid.innerHTML = '';
    empty.style.display = 'none';

    const res = await window.GidaOnline.api('/api/properties.php?' + params.toString());
    loading.style.display = 'none';

    if (!res.ok) {
      summary.textContent = 'Unable to load properties right now.';
      return;
    }

    lastProperties = res.properties || [];
    summary.textContent = `Showing ${lastProperties.length} of ${res.total} state-verified properties in Kano`;

    if (!lastProperties.length) {
      empty.style.display = 'block';
      pagination.innerHTML = '';
      renderMap([]);
      return;
    }

    grid.innerHTML = lastProperties.map((p) => `
      <article class="property-card">
        <div class="property-media">
          <img src="${esc(p.primary_photo)}" alt="${esc(p.title)}" loading="lazy">
          <span class="property-pill-left">${esc(p.property_type)}</span>
          <span class="property-pill-right">${esc(p.condition_type)}</span>
          <span class="property-pill-area">${esc(p.neighborhood)}</span>
        </div>
        <div class="property-body">
          <div class="property-top-row">
            <span class="property-code">${esc(p.registry_code)}</span>
            ${p.landlord_verified === 'verified' ? '<span class="badge badge-success">Landlord Verified</span>' : ''}
          </div>
          <h3 class="property-title"><a href="/property.php?id=${Number(p.id)}">${esc(p.title)}</a></h3>
          <div class="property-specs">
            <span class="property-spec-item">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
              ${Number(p.bedrooms)} Bed${Number(p.bedrooms) > 1 ? 's' : ''}
            </span>
            <span class="property-spec-item">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6 6.5 3.5a1.5 1.5 0 0 0-1-.5C4.683 3 4 3.683 4 4.5V17a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/><line x1="10" x2="8" y1="5" y2="7"/><line x1="2" x2="22" y1="12" y2="12"/></svg>
              ${Number(p.bathrooms)} Bath${Number(p.bathrooms) > 1 ? 's' : ''}
            </span>
            <span class="property-spec-item">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              ${esc(p.landlord_name)}
            </span>
          </div>
          <div class="property-price-row">
            <div>
              <span class="property-rent-label">Annual Rent</span>
              <div class="property-price">${window.GidaOnline.formatNaira(p.annual_rent)}<span>/yr</span></div>
            </div>
            <a href="/property.php?id=${Number(p.id)}" class="btn btn-primary btn-sm">View &amp; Rent Property &rarr;</a>
          </div>
          <div class="property-actions">
            <button type="button" class="btn btn-outline btn-sm" style="flex:1;" data-save-prop="${Number(p.id)}">Save</button>
            <button type="button" class="btn btn-outline btn-sm" style="flex:1;" data-compare-prop="${Number(p.id)}">Compare</button>
          </div>
        </div>
      </article>
    `).join('');

    window.dispatchEvent(new Event('storage'));
    renderPagination(res.page, res.total_pages);
    renderMap(lastProperties);
  }

  function renderPagination(page, totalPages) {
    if (totalPages <= 1) {
      pagination.innerHTML = '';
      return;
    }
    let html = '';
    for (let i = 1; i <= totalPages; i++) {
      if (i === page) {
        html += `<span class="is-current">${i}</span>`;
      } else {
        html += `<a href="#page-${i}" data-page="${i}">${i}</a>`;
      }
    }
    pagination.innerHTML = html;
  }

  function renderMap(props) {
    if (!mapCanvas) return;
    mapPinCount.textContent = `${props.length} pin${props.length === 1 ? '' : 's'} plotted`;

    const minLat = 11.895, maxLat = 12.035;
    const minLng = 8.470, maxLng = 8.600;

    let html = `
      <svg viewBox="0 0 800 360" preserveAspectRatio="none" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;">
        <rect width="800" height="360" fill="#EDF2F7"/>
        <path d="M0,180 Q260,150 520,175 T800,145" stroke="#CBD5E1" stroke-width="6" fill="none"/>
        <path d="M360,0 Q390,170 425,360" stroke="#CBD5E1" stroke-width="5" fill="none"/>
        <path d="M120,60 L690,290" stroke="#DCE3EC" stroke-width="3" stroke-dasharray="6,6" fill="none"/>
        <text x="16" y="26" fill="#526377" font-size="12" font-family="Inter, sans-serif" font-weight="600">Kano Metropolitan Regulatory Map Grid (Lat 11.90°N – 12.04°N)</text>
      </svg>
    `;

    props.forEach((p, idx) => {
      const lat = Number(p.latitude || 11.98);
      const lng = Number(p.longitude || 8.54);
      const xPct = Math.min(92, Math.max(8, ((lng - minLng) / (maxLng - minLng)) * 100));
      const yPct = Math.min(86, Math.max(14, (1 - (lat - minLat) / (maxLat - minLat)) * 100));
      html += `
        <a href="/property.php?id=${Number(p.id)}"
           style="position:absolute;left:${xPct.toFixed(1)}%;top:${yPct.toFixed(1)}%;transform:translate(-50%,-50%);
                  background:#064E3B;color:#FFFFFF;border:2px solid #F5C518;border-radius:999px;
                  padding:4px 10px;font-size:11px;font-weight:700;text-decoration:none;white-space:nowrap;
                  box-shadow:0 2px 8px rgba(0,0,0,0.22);z-index:${10 + idx};"
           title="${esc(p.title)} — ${window.GidaOnline.formatNaira(p.annual_rent)}">
          ${esc(p.neighborhood)} · ${window.GidaOnline.formatNaira(p.annual_rent)}
        </a>
      `;
    });

    mapCanvas.innerHTML = html;
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    loadProperties(1);
  });

  document.getElementById('reset-filters-btn').addEventListener('click', () => {
    form.reset();
    loadProperties(1);
  });

  document.getElementById('empty-reset-btn').addEventListener('click', () => {
    form.reset();
    loadProperties(1);
  });

  pagination.addEventListener('click', (e) => {
    const link = e.target.closest('[data-page]');
    if (link) {
      e.preventDefault();
      loadProperties(Number(link.getAttribute('data-page')));
    }
  });

  if (toggleMapBtn) {
    toggleMapBtn.addEventListener('click', () => {
      const shown = mapPanel.style.display !== 'none';
      mapPanel.style.display = shown ? 'none' : 'block';
      toggleMapBtn.textContent = shown ? 'Show Kano Property Map' : 'Hide Kano Property Map';
    });
  }

  loadProperties(1);
})();
