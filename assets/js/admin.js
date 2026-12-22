(function () {
  const alertBox = document.getElementById('adm-alert');
  let state = {};

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function showAlert(type, msg) {
    alertBox.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
  }

  function showTab(tab) {
    document.querySelectorAll('[data-adm-tab]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-adm-tab') === tab));
    document.querySelectorAll('[data-adm-pane]').forEach((p) => {
      p.style.display = p.getAttribute('data-adm-pane') === tab ? 'block' : 'none';
    });
  }

  document.querySelectorAll('[data-adm-tab]').forEach((btn) => {
    btn.addEventListener('click', () => showTab(btn.getAttribute('data-adm-tab')));
  });

  async function refresh() {
    const res = await window.GidaOnline.api('/api/admin.php');
    if (!res.ok) {
      showAlert('danger', res.error || 'Failed to load admin console.');
      return;
    }
    state = res;
    renderOverview();
    renderProperties();
    renderLandlords();
    renderApplications();
    renderPayments();
    renderApprovals();
    renderCertificates();
    renderComplaints();
    renderReports();
    renderAudit();
    renderOfficers();
    renderUsers();
    renderTaxes();
    renderUserTransactions();
  }

  function renderOverview() {
    const k = state.kpis || {};
    document.getElementById('adm-kpi-grid').innerHTML = `
      <div class="panel" style="border-top:4px solid var(--navy);">
        <div class="text-small text-muted" style="font-weight:700;">Active / Total Properties</div>
        <div style="font-size:1.75rem;font-weight:800;color:var(--navy);margin:4px 0;">${k.verified_properties} / ${k.total_properties}</div>
        <div class="text-small text-muted">${k.pending_properties} pending review</div>
      </div>
      <div class="panel" style="border-top:4px solid var(--green);">
        <div class="text-small text-muted" style="font-weight:700;">Approved Tenancies</div>
        <div style="font-size:1.75rem;font-weight:800;color:var(--green);margin:4px 0;">${k.approved_tenancies}</div>
        <div class="text-small text-muted">${k.pending_applications} awaiting review</div>
      </div>
      <div class="panel" style="border-top:4px solid var(--gold);">
        <div class="text-small text-muted" style="font-weight:700;">Verified Revenue</div>
        <div style="font-size:1.65rem;font-weight:800;color:var(--navy);margin:4px 0;">${window.GidaOnline.formatNaira(k.verified_revenue)}</div>
        <div class="text-small text-muted">${k.active_certificates} active certificates</div>
      </div>
      <div class="panel" style="border-top:4px solid ${k.flagged_cases > 0 ? 'var(--danger)' : 'var(--green)'};">
        <div class="text-small text-muted" style="font-weight:700;">Compliance &amp; Disputes</div>
        <div style="font-size:1.75rem;font-weight:800;color:${k.flagged_cases > 0 ? 'var(--danger)' : 'var(--navy)'};margin:4px 0;">${k.open_complaints} Open</div>
        <div class="text-small text-muted">${k.flagged_cases} flagged applications</div>
      </div>
    `;
    const rows = state.neighborhood_stats || [];
    document.getElementById('adm-overview-table').innerHTML = `
      <div class="table-wrap"><table class="data-table"><thead><tr><th>Neighborhood</th><th>Properties</th><th>Approved Tenancies</th><th>Verified Volume</th></tr></thead><tbody>
      ${rows.map((r) => `<tr><td><strong>${esc(r.neighborhood)}</strong></td><td>${r.property_count}</td><td>${r.tenancy_count}</td><td>${window.GidaOnline.formatNaira(r.revenue)}</td></tr>`).join('')}
      </tbody></table></div>
    `;
  }

  function renderProperties() {
    const llSelect = document.getElementById('ah-landlord');
    if (llSelect && state.landlords) {
      const currentVal = llSelect.value;
      llSelect.innerHTML = `<option value="">-- Select Registered Landlord --</option>` +
        state.landlords.map((l) => `<option value="${l.id}">${esc(l.full_name)} (${esc(l.phone)})</option>`).join('') +
        `<option value="new">+ Register New Property Owner Inline</option>`;
      if (currentVal) llSelect.value = currentVal;
    }

    const el = document.getElementById('adm-properties-table');
    if (!el || !state.properties) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Code &amp; Title</th><th>Area &amp; Address</th><th>Landlord</th><th>Rent</th><th>Verification</th><th>Availability</th><th>Manage &amp; Photos</th></tr></thead><tbody>
      ${state.properties.map((p) => `<tr>
        <td><strong>${esc(p.registry_code)}</strong><br><span class="text-small">${esc(p.title)}</span><br><span class="text-small text-muted">${Number(p.photo_count || 0)} photo(s)</span></td>
        <td><strong>${esc(p.neighborhood)}</strong><br><span class="text-small text-muted">${esc(p.street_address)}</span></td>
        <td>${esc(p.landlord_name)}</td>
        <td><strong>${window.GidaOnline.formatNaira(p.annual_rent)}</strong></td>
        <td>
          <select class="form-control adm-prop-status" data-id="${p.id}" style="min-height:34px;padding:4px 8px;font-size:0.82rem;">
            <option value="verified" ${p.verification_status === 'verified' ? 'selected' : ''}>Verified</option>
            <option value="pending" ${p.verification_status === 'pending' ? 'selected' : ''}>Pending</option>
            <option value="rejected" ${p.verification_status === 'rejected' ? 'selected' : ''}>Rejected</option>
            <option value="suspended" ${p.verification_status === 'suspended' ? 'selected' : ''}>Suspended</option>
          </select>
        </td>
        <td>
          <select class="form-control adm-list-status" data-id="${p.id}" style="min-height:34px;padding:4px 8px;font-size:0.82rem;">
            <option value="active" ${p.listing_status === 'active' ? 'selected' : ''}>Active</option>
            <option value="inactive" ${p.listing_status === 'inactive' ? 'selected' : ''}>Inactive</option>
            <option value="rented" ${p.listing_status === 'rented' ? 'selected' : ''}>Rented</option>
          </select>
        </td>
        <td>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm adm-photos-btn" data-id="${p.id}">Photos (${Number(p.photo_count || 0)})</button>
            <button type="button" class="btn btn-outline btn-sm adm-edit-prop-btn" data-id="${p.id}">Edit</button>
            <a href="/property.php?id=${p.id}" target="_blank" class="btn btn-navy btn-sm">View</a>
          </div>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function resetHouseForm() {
    const form = document.getElementById('adm-house-form');
    if (!form) return;
    form.reset();
    document.getElementById('adm-house-action').value = 'admin_create_property';
    document.getElementById('adm-house-id').value = '';
    document.getElementById('adm-house-form-title').textContent = 'Register a New House';
    document.getElementById('ah-new-landlord-fields').style.display = 'none';
    document.querySelectorAll('.adm-photo-preview').forEach((box) => { box.innerHTML = ''; });
  }

  function openPhotoManager(propId) {
    const prop = (state.properties || []).find((x) => Number(x.id) === Number(propId));
    const mgr = document.getElementById('adm-photo-manager');
    if (!prop || !mgr) return;

    const photos = prop.photos || [];
    mgr.style.display = 'block';
    mgr.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
        <div>
          <h3 style="margin-bottom:2px;">House Photo Gallery: ${esc(prop.registry_code)} — ${esc(prop.title)}</h3>
          <p class="text-small text-muted" style="margin-bottom:0;">Manage exterior, interior, bedroom, kitchen, bathroom, and compound photos.</p>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="adm-close-photo-mgr">Close Gallery</button>
      </div>

      <div class="grid-3" style="gap:12px;margin-bottom:18px;">
        ${photos.map((ph) => `
          <div class="panel" style="padding:10px;">
            <div style="background:#EAEFF4;border-radius:6px;padding:6px;text-align:center;margin-bottom:8px;">
              <img src="${esc(ph.file_path)}" alt="${esc(ph.caption)}" style="max-height:150px;width:auto;max-width:100%;margin:0 auto;object-fit:contain;">
            </div>
            <div class="text-small" style="font-weight:600;margin-bottom:6px;">${esc(ph.caption)}</div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
              ${Number(ph.is_primary) === 1
                ? '<span class="badge badge-success">Cover Photo</span>'
                : `<button type="button" class="btn btn-outline btn-sm adm-set-cover-btn" data-prop-id="${prop.id}" data-photo-id="${ph.id}">Set Cover</button>`}
              <button type="button" class="btn btn-danger btn-sm adm-del-photo-btn" data-prop-id="${prop.id}" data-photo-id="${ph.id}">Delete</button>
            </div>
          </div>
        `).join('')}
      </div>

      <form id="adm-add-photos-form" data-prop-id="${prop.id}" enctype="multipart/form-data" class="panel" style="padding:16px;">
        <h4 style="font-size:0.92rem;margin-bottom:10px;color:var(--green);">Upload Additional Room / House Part Pictures</h4>
        <div class="grid-3" style="gap:10px;margin-bottom:12px;">
          <div class="form-group"><label>Exterior / Front View</label><input type="file" name="photo_exterior[]" accept="image/jpeg,image/png,image/webp" multiple></div>
          <div class="form-group"><label>Inside / Living Room</label><input type="file" name="photo_interior[]" accept="image/jpeg,image/png,image/webp" multiple></div>
          <div class="form-group"><label>Bedrooms</label><input type="file" name="photo_bedroom[]" accept="image/jpeg,image/png,image/webp" multiple></div>
          <div class="form-group"><label>Kitchen &amp; Dining</label><input type="file" name="photo_kitchen[]" accept="image/jpeg,image/png,image/webp" multiple></div>
          <div class="form-group"><label>Bathrooms</label><input type="file" name="photo_bathroom[]" accept="image/jpeg,image/png,image/webp" multiple></div>
          <div class="form-group"><label>Compound / Other</label><input type="file" name="photo_compound[]" accept="image/jpeg,image/png,image/webp" multiple></div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Upload Selected Photos</button>
      </form>
    `;
    mgr.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function renderLandlords() {
    const el = document.getElementById('adm-landlords-table');
    if (el && state.landlords) {
      el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Landlord</th><th>NIN &amp; Contact</th><th>Status</th><th>Action</th></tr></thead><tbody>
        ${state.landlords.map((l) => `<tr>
          <td><strong>${esc(l.full_name)}</strong><br><span class="text-small text-muted">${esc(l.residential_address)}</span></td>
          <td>NIN: ${esc(l.nin)}<br><span class="text-small">${esc(l.phone)} · ${esc(l.email)}</span></td>
          <td><span class="badge badge-${l.verification_status === 'verified' ? 'success' : (l.verification_status === 'pending' ? 'warning' : 'danger')}">${esc(l.verification_status)}</span></td>
          <td>
            <select class="form-control adm-ll-status" data-id="${l.id}" style="min-height:34px;padding:4px 8px;font-size:0.82rem;">
              <option value="verified" ${l.verification_status === 'verified' ? 'selected' : ''}>Verified</option>
              <option value="pending" ${l.verification_status === 'pending' ? 'selected' : ''}>Pending</option>
              <option value="rejected" ${l.verification_status === 'rejected' ? 'selected' : ''}>Rejected</option>
              <option value="suspended" ${l.verification_status === 'suspended' ? 'selected' : ''}>Suspended</option>
            </select>
          </td>
        </tr>`).join('')}
      </tbody></table></div>`;
    }

    const enqEl = document.getElementById('adm-enquiries-list');
    if (enqEl && state.enquiries) {
      if (!state.enquiries.length) {
        enqEl.innerHTML = '<p class="text-muted">No tenant enquiries received yet.</p>';
        return;
      }
      enqEl.innerHTML = state.enquiries.map((e) => `
        <div class="panel-muted" style="margin-bottom:12px;">
          <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
            <strong>${esc(e.sender_name)} (${esc(e.sender_phone)} &middot; ${esc(e.sender_email)})</strong>
            <span class="badge badge-${e.status === 'replied' ? 'success' : 'warning'}">${esc(e.status)}</span>
          </div>
          <div class="text-small text-muted" style="margin-bottom:6px;">
            Property: <strong>${esc(e.registry_code)}</strong> — ${esc(e.property_title)} (Owner: ${esc(e.landlord_name)})
          </div>
          <p class="text-small" style="margin-bottom:8px;">${esc(e.message)}</p>
          ${e.landlord_reply ? `<div class="alert alert-success text-small" style="margin-bottom:0;"><strong>Sent Response:</strong> ${esc(e.landlord_reply)}</div>` : `
            <form class="adm-enq-reply-form" data-id="${e.id}" style="display:flex;gap:8px;flex-wrap:wrap;">
              <input type="text" class="form-control" name="reply" placeholder="Reply to prospective tenant..." required style="flex:1;min-width:220px;">
              <button type="submit" class="btn btn-primary btn-sm">Send Response</button>
            </form>
          `}
        </div>
      `).join('');
    }
  }

  function renderApplications(filter = '') {
    const el = document.getElementById('adm-applications-table');
    if (!el || !state.applications) return;
    const q = filter.toLowerCase();
    const list = state.applications.filter((a) => !q || (a.tracking_id + ' ' + a.tenant_full_name + ' ' + a.tenant_nin + ' ' + a.guarantor_phone).toLowerCase().includes(q));
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tracking ID</th><th>Tenant &amp; NIN</th><th>Property</th><th>Payment</th><th>Status</th><th>Dossier</th></tr></thead><tbody>
      ${list.map((a) => `<tr>
        <td><strong>${esc(a.tracking_id)}</strong><br><span class="text-small text-muted">${esc(a.submitted_at || a.updated_at)}</span></td>
        <td><strong>${esc(a.tenant_full_name)}</strong><br><span class="text-small">NIN: ${esc(a.tenant_nin)}</span></td>
        <td>${esc(a.registry_code)}<br><span class="text-small text-muted">${esc(a.neighborhood)}</span></td>
        <td><span class="badge badge-${a.payment_status === 'verified' ? 'success' : 'warning'}">${esc(a.payment_status)}</span></td>
        <td><span class="badge badge-${a.status === 'approved' ? 'success' : (a.status === 'flagged' || a.status === 'revoked' || a.status === 'rejected' ? 'danger' : 'warning')}">${esc(a.status)}</span></td>
        <td><button type="button" class="btn btn-navy btn-sm adm-view-dossier" data-id="${a.id}">Inspect Full Dossier</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderPayments() {
    const el = document.getElementById('adm-payments-table');
    if (!el || !state.applications) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tracking ID</th><th>Tenant</th><th>Reference &amp; Provider</th><th>Total Payable</th><th>Payment Status</th><th>Reconcile</th></tr></thead><tbody>
      ${state.applications.map((a) => `<tr>
        <td><strong>${esc(a.tracking_id)}</strong></td>
        <td>${esc(a.tenant_full_name)}</td>
        <td><code>${esc(a.payment_reference || 'N/A')}</code><br><span class="text-small text-muted">${esc(a.payment_provider)} (${esc(a.payment_method)})</span></td>
        <td><strong>${window.GidaOnline.formatNaira(a.total_payable)}</strong></td>
        <td><span class="badge badge-${a.payment_status === 'verified' ? 'success' : (a.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(a.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-pay-btn" data-id="${a.id}" data-status="verified">Verify Receipt</button>
          <button type="button" class="btn btn-danger btn-sm adm-pay-btn" data-id="${a.id}" data-status="failed">Mark Failed</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderApprovals() {
    const el = document.getElementById('adm-approvals-table');
    if (!el || !state.applications) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tracking ID</th><th>Tenant</th><th>Payment</th><th>App Status</th><th>Decision</th></tr></thead><tbody>
      ${state.applications.map((a) => `<tr>
        <td><strong>${esc(a.tracking_id)}</strong></td>
        <td>${esc(a.tenant_full_name)}<br><span class="text-small text-muted">Guarantor: ${esc(a.guarantor_name)}</span></td>
        <td><span class="badge badge-${a.payment_status === 'verified' ? 'success' : 'warning'}">${esc(a.payment_status)}</span></td>
        <td><span class="badge badge-${a.status === 'approved' ? 'success' : (a.status === 'flagged' || a.status === 'revoked' ? 'danger' : 'warning')}">${esc(a.status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-review-btn" data-id="${a.id}" data-decision="approved">Approve &amp; Issue</button>
          <button type="button" class="btn btn-outline btn-sm adm-review-btn" data-id="${a.id}" data-decision="flagged">Flag Watchlist</button>
          <button type="button" class="btn btn-danger btn-sm adm-review-btn" data-id="${a.id}" data-decision="rejected">Reject</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderCertificates() {
    const el = document.getElementById('adm-certificates-table');
    if (!el || !state.certificates) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Cert # / Tracking ID</th><th>Tenant &amp; Property</th><th>Status</th><th>Issued By</th><th>Actions</th></tr></thead><tbody>
      ${state.certificates.map((c) => `<tr>
        <td><strong>${esc(c.certificate_number)}</strong><br><span class="text-small">${esc(c.tracking_id)}</span></td>
        <td>${esc(c.tenant_full_name)}<br><span class="text-small text-muted">${esc(c.property_title)}</span></td>
        <td><span class="badge badge-${c.status === 'active' ? 'success' : (c.status === 'pending' ? 'warning' : 'danger')}">${esc(c.status)}</span></td>
        <td>${esc(c.officer_name || 'Pending')}</td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <a href="/certificate.php?id=${esc(c.tracking_id)}" target="_blank" class="btn btn-outline btn-sm">Open</a>
          ${c.status !== 'active' ? `<button type="button" class="btn btn-primary btn-sm adm-cert-btn" data-id="${c.id}" data-status="active">Activate</button>` : ''}
          ${c.status !== 'revoked' ? `<button type="button" class="btn btn-danger btn-sm adm-cert-btn" data-id="${c.id}" data-status="revoked">Revoke</button>` : ''}
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderComplaints() {
    const el = document.getElementById('adm-complaints-list');
    if (!el || !state.complaints) return;
    if (!state.complaints.length) {
      el.innerHTML = '<p class="text-muted">No complaints recorded.</p>';
      return;
    }
    el.innerHTML = state.complaints.map((c) => `
      <div class="panel-muted" style="margin-bottom:12px;">
        <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
          <strong>${esc(c.reference_code)} — ${esc(c.subject)}</strong>
          <span class="badge badge-${c.status === 'resolved' ? 'success' : 'warning'}">${esc(c.status)}</span>
        </div>
        <div class="text-small text-muted" style="margin-bottom:6px;">
          Complainant: ${esc(c.complainant_name)} (${esc(c.complainant_phone)}) · Category: ${esc(c.category)} · Tracking ID: ${esc(c.tracking_id || 'N/A')}
        </div>
        <p class="text-small">${esc(c.description)}</p>
        <form class="adm-complaint-form" data-id="${c.id}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <select name="status" class="form-control" style="max-width:190px;">
            <option value="open" ${c.status === 'open' ? 'selected' : ''}>Open</option>
            <option value="under_mediation" ${c.status === 'under_mediation' ? 'selected' : ''}>Under Mediation</option>
            <option value="resolved" ${c.status === 'resolved' ? 'selected' : ''}>Resolved</option>
            <option value="dismissed" ${c.status === 'dismissed' ? 'selected' : ''}>Dismissed</option>
          </select>
          <input type="text" name="resolution_notes" class="form-control" style="flex:1;min-width:200px;" value="${esc(c.resolution_notes || '')}" placeholder="Mediation / resolution notes...">
          <button type="submit" class="btn btn-navy btn-sm">Update Case</button>
        </form>
      </div>
    `).join('');
  }

  function renderReports() {
    const el = document.getElementById('adm-reports-table');
    if (!el || !state.neighborhood_stats) return;
    el.innerHTML = document.getElementById('adm-overview-table').innerHTML;
  }

  function renderAudit() {
    const el = document.getElementById('adm-audit-table');
    if (!el || !state.audit_logs) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead><tbody>
      ${state.audit_logs.map((l) => `<tr>
        <td class="text-small">${esc(l.created_at)}</td>
        <td><strong>${esc(l.actor_name)}</strong> (${esc(l.actor_type)})</td>
        <td><code>${esc(l.action)}</code></td>
        <td class="text-small">${esc(l.entity_type)} #${esc(l.entity_id)}</td>
        <td class="text-small text-muted">${esc(l.ip_address)}</td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderOfficers() {
    const el = document.getElementById('adm-officers-table');
    if (!el || !state.officers) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Staff ID &amp; Name</th><th>Role &amp; Designation</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.officers.map((o) => `<tr>
        <td><strong>${esc(o.staff_id)}</strong> — ${esc(o.full_name)}<br><span class="text-small text-muted">${esc(o.email)}</span></td>
        <td><span class="badge badge-neutral">${esc(o.role)}</span><br><span class="text-small">${esc(o.designation)}</span></td>
        <td><span class="badge badge-${o.status === 'active' ? 'success' : 'danger'}">${esc(o.status)}</span></td>
        <td>
          <button type="button" class="btn btn-outline btn-sm adm-officer-toggle" data-id="${o.id}" data-status="${o.status === 'active' ? 'suspended' : 'active'}">
            ${o.status === 'active' ? 'Suspend' : 'Activate'}
          </button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  // Event listeners
  const appSearch = document.getElementById('adm-app-search');
  if (appSearch) {
    appSearch.addEventListener('input', (e) => renderApplications(e.target.value));
  }

  document.addEventListener('change', async (e) => {
    const propSel = e.target.closest('.adm-prop-status');
    if (propSel) {
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'verify_property', property_id: Number(propSel.getAttribute('data-id')), verification_status: propSel.value },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }
    const listSel = e.target.closest('.adm-list-status');
    if (listSel) {
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'admin_toggle_listing_status', property_id: Number(listSel.getAttribute('data-id')), listing_status: listSel.value },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }
    const llSel = e.target.closest('.adm-ll-status');
    if (llSel) {
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'verify_landlord', landlord_id: Number(llSel.getAttribute('data-id')), verification_status: llSel.value },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }
  });

  document.addEventListener('click', async (e) => {
    const dosBtn = e.target.closest('.adm-view-dossier');
    if (dosBtn) {
      const a = (state.applications || []).find((x) => Number(x.id) === Number(dosBtn.getAttribute('data-id')));
      if (!a) return;
      const box = document.getElementById('adm-dossier-panel');
      box.style.display = 'block';
      box.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
          <h3 style="margin-bottom:0;">Full Statutory Dossier: ${esc(a.tracking_id)}</h3>
          <a href="/certificate.php?id=${esc(a.tracking_id)}" target="_blank" class="btn btn-outline btn-sm">Open Certificate</a>
        </div>
        <div class="grid-2 text-small">
          <div>
            <strong>Primary Tenant</strong><br>
            Name: ${esc(a.tenant_full_name)} · NIN: ${esc(a.tenant_nin)}<br>
            Phone: ${esc(a.tenant_phone)} · Email: ${esc(a.tenant_email)}<br>
            Occupation: ${esc(a.tenant_occupation)}<br>
            Current Address: ${esc(a.tenant_current_address)}<br>
            Workplace: ${esc(a.employer_name)} (${esc(a.workplace_department)})<br>
            Workplace Addr: ${esc(a.tenant_workplace_address)}<br>
            Supervisor: ${esc(a.supervisor_name)} (${esc(a.supervisor_phone)})
          </div>
          <div>
            <strong>Family, Next-of-Kin &amp; Legal Guarantor</strong><br>
            Marital: ${esc(a.marital_status)} · Spouse: ${esc(a.spouse_name || 'N/A')} (${esc(a.spouse_phone || 'N/A')}) · Dependents: ${a.dependents_count}<br>
            NOK 1: ${esc(a.nok1_name)} (${esc(a.nok1_relationship)}) — ${esc(a.nok1_phone)} — ${esc(a.nok1_address)}<br>
            NOK 2: ${esc(a.nok2_name)} (${esc(a.nok2_relationship)}) — ${esc(a.nok2_phone)} — ${esc(a.nok2_address)}<br>
            <strong>Legal Guarantor:</strong> ${esc(a.guarantor_name)} (${esc(a.guarantor_relationship)})<br>
            Guarantor NIN: ${esc(a.guarantor_nin)} · Phone: ${esc(a.guarantor_phone)}<br>
            Guarantor Workplace: ${esc(a.guarantor_workplace)}<br>
            Guarantor Residence: ${esc(a.guarantor_address)}
          </div>
        </div>
      `;
    }

    const payBtn = e.target.closest('.adm-pay-btn');
    if (payBtn) {
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'verify_payment', application_id: Number(payBtn.getAttribute('data-id')), payment_status: payBtn.getAttribute('data-status') },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }

    const revBtn = e.target.closest('.adm-review-btn');
    if (revBtn) {
      const decision = revBtn.getAttribute('data-decision');
      const notes = decision === 'approved' ? 'Verified and officially approved by KSHRA Registrar.' : (prompt('Enter officer review note for ' + decision + ':') || '');
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'review_application', application_id: Number(revBtn.getAttribute('data-id')), decision, review_notes: notes },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }

    const certBtn = e.target.closest('.adm-cert-btn');
    if (certBtn) {
      const status = certBtn.getAttribute('data-status');
      const reason = status === 'revoked' ? (prompt('Enter revocation reason:') || 'Revoked by Registrar') : '';
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'certificate_action', certificate_id: Number(certBtn.getAttribute('data-id')), status, reason },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }

    const offBtn = e.target.closest('.adm-officer-toggle');
    if (offBtn) {
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'toggle_officer_status', officer_id: Number(offBtn.getAttribute('data-id')), status: offBtn.getAttribute('data-status') },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }

    if (e.target.id === 'adm-quick-register-btn') {
      showTab('properties');
      resetHouseForm();
      document.getElementById('adm-house-panel').style.display = 'block';
      document.getElementById('adm-house-panel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    if (e.target.id === 'adm-toggle-house-form') {
      const panel = document.getElementById('adm-house-panel');
      const willOpen = panel.style.display === 'none';
      if (willOpen) resetHouseForm();
      panel.style.display = willOpen ? 'block' : 'none';
    }

    if (e.target.id === 'adm-close-house-form') {
      document.getElementById('adm-house-panel').style.display = 'none';
    }

    if (e.target.id === 'adm-reset-house-form') {
      resetHouseForm();
    }

    if (e.target.id === 'adm-close-photo-mgr') {
      document.getElementById('adm-photo-manager').style.display = 'none';
    }

    const photosBtn = e.target.closest('.adm-photos-btn');
    if (photosBtn) {
      openPhotoManager(photosBtn.getAttribute('data-id'));
    }

    const editPropBtn = e.target.closest('.adm-edit-prop-btn');
    if (editPropBtn) {
      const p = (state.properties || []).find((x) => Number(x.id) === Number(editPropBtn.getAttribute('data-id')));
      if (p) {
        resetHouseForm();
        document.getElementById('adm-house-panel').style.display = 'block';
        document.getElementById('adm-house-action').value = 'admin_update_property';
        document.getElementById('adm-house-id').value = p.id;
        document.getElementById('adm-house-form-title').textContent = 'Edit House & Photos: ' + p.registry_code;
        document.getElementById('ah-landlord').value = p.landlord_id;
        document.getElementById('ah-neighborhood').value = p.neighborhood;
        document.getElementById('ah-street').value = p.street_address;
        document.getElementById('ah-lat').value = p.latitude;
        document.getElementById('ah-lng').value = p.longitude;
        document.getElementById('ah-title').value = p.title;
        document.getElementById('ah-type').value = p.property_type;
        document.getElementById('ah-beds').value = p.bedrooms;
        document.getElementById('ah-baths').value = p.bathrooms;
        document.getElementById('ah-cond').value = p.condition_type;
        document.getElementById('ah-rent').value = p.annual_rent;
        document.getElementById('ah-caution').value = p.caution_deposit;
        document.getElementById('ah-service').value = p.service_charge;
        document.getElementById('ah-ver').value = p.verification_status;
        document.getElementById('ah-list').value = p.listing_status;
        document.getElementById('ah-desc').value = p.description;
        document.getElementById('ah-featured').checked = Number(p.is_featured) === 1;
        try {
          const am = JSON.parse(p.amenities_json || '[]');
          document.getElementById('ah-amenities').value = Array.isArray(am) ? am.join(', ') : '';
        } catch {
          document.getElementById('ah-amenities').value = '';
        }
        document.getElementById('adm-house-panel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }

    const coverBtn = e.target.closest('.adm-set-cover-btn');
    if (coverBtn) {
      const propId = Number(coverBtn.getAttribute('data-prop-id'));
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'admin_set_primary_photo', property_id: propId, photo_id: Number(coverBtn.getAttribute('data-photo-id')) },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      await refresh();
      openPhotoManager(propId);
    }

    const delPhotoBtn = e.target.closest('.adm-del-photo-btn');
    if (delPhotoBtn) {
      const propId = Number(delPhotoBtn.getAttribute('data-prop-id'));
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'admin_delete_photo', property_id: propId, photo_id: Number(delPhotoBtn.getAttribute('data-photo-id')) },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      await refresh();
      openPhotoManager(propId);
    }
  });

  // Live neighborhood coordinates + inline landlord toggle + photo preview
  document.addEventListener('change', (e) => {
    if (e.target.id === 'ah-landlord') {
      document.getElementById('ah-new-landlord-fields').style.display = e.target.value === 'new' ? 'grid' : 'none';
    }
    if (e.target.id === 'ah-neighborhood') {
      const opt = e.target.options[e.target.selectedIndex];
      if (opt) {
        document.getElementById('ah-lat').value = opt.getAttribute('data-lat') || '11.9972';
        document.getElementById('ah-lng').value = opt.getAttribute('data-lng') || '8.5495';
      }
    }
    const photoInput = e.target.closest('.adm-photo-input');
    if (photoInput) {
      const box = document.getElementById(photoInput.getAttribute('data-preview'));
      if (!box) return;
      box.innerHTML = '';
      Array.from(photoInput.files || []).forEach((file) => {
        const reader = new FileReader();
        reader.onload = (ev) => {
          const img = document.createElement('img');
          img.src = ev.target.result;
          img.alt = file.name;
          img.style.cssText = 'height:56px;width:auto;border-radius:4px;border:1px solid #CBD5E1;object-fit:contain;';
          box.appendChild(img);
        };
        reader.readAsDataURL(file);
      });
    }
  });

  document.addEventListener('submit', async (e) => {
    if (e.target.id === 'adm-house-form') {
      e.preventDefault();
      const fd = new FormData(e.target);
      const res = await window.GidaOnline.api('/api/admin.php', { method: 'POST', body: fd });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      if (res.ok) {
        document.getElementById('adm-house-panel').style.display = 'none';
        resetHouseForm();
        await refresh();
      }
      return;
    }

    if (e.target.id === 'adm-add-photos-form') {
      e.preventDefault();
      const propId = Number(e.target.getAttribute('data-prop-id'));
      const fd = new FormData(e.target);
      fd.append('action', 'admin_upload_property_photos');
      fd.append('property_id', String(propId));
      const res = await window.GidaOnline.api('/api/admin.php', { method: 'POST', body: fd });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      if (res.ok) {
        await refresh();
        openPhotoManager(propId);
      }
      return;
    }

    if (e.target.id === 'adm-landlord-form') {
      e.preventDefault();
      const fd = new FormData(e.target);
      const body = Object.fromEntries(fd.entries());
      body.action = 'admin_create_landlord';
      const res = await window.GidaOnline.api('/api/admin.php', { method: 'POST', body });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      if (res.ok) {
        e.target.reset();
        function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
      }
      return;
    }

    const enqForm = e.target.closest('.adm-enq-reply-form');
    if (enqForm) {
      e.preventDefault();
      const fd = new FormData(enqForm);
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'admin_reply_enquiry', enquiry_id: Number(enqForm.getAttribute('data-id')), reply: fd.get('reply') },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      if (res.ok) refresh();
      return;
    }
    const cmpForm = e.target.closest('.adm-complaint-form');
    if (cmpForm) {
      e.preventDefault();
      const fd = new FormData(cmpForm);
      const res = await window.GidaOnline.api('/api/admin.php', {
        method: 'POST',
        body: { action: 'update_complaint', complaint_id: Number(cmpForm.getAttribute('data-id')), status: fd.get('status'), resolution_notes: fd.get('resolution_notes') },
      });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
    }

    if (e.target.id === 'adm-qr-form') {
      e.preventDefault();
      const id = document.getElementById('adm-qr-input').value.trim();
      const res = await window.GidaOnline.api('/api/verify.php?id=' + encodeURIComponent(id));
      const out = document.getElementById('adm-qr-result');
      if (!res.ok) {
        out.innerHTML = `<div class="alert alert-danger">${esc(res.error)}</div>`;
      } else {
        const r = res.record;
        out.innerHTML = `<div class="panel-muted"><strong>${esc(r.tracking_id)}</strong> — ${res.officially_approved ? '<span class="badge badge-success">Officially Approved</span>' : '<span class="badge badge-warning">Pending / Not Approved</span>'}<br>Property: ${esc(r.property_title)} (${esc(r.neighborhood)})<br>Certificate: ${esc(r.certificate_number || 'Pending')}<br>Authority: ${esc(r.issuing_authority)}</div>`;
      }
    }

    if (e.target.id === 'adm-tax-form') {
      e.preventDefault();
      const fd = new FormData(e.target);
      const body = Object.fromEntries(fd.entries());
      body.action = 'admin_save_tax_rule';
      body.is_active = e.target.querySelector('input[name="is_active"]').checked ? 1 : 0;
      const res = await window.GidaOnline.api('/api/admin.php', { method: 'POST', body });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      if (res.ok) {
        e.target.reset();
        refresh();
      }
      return;
    }

    if (e.target.id === 'adm-officer-form') {
      e.preventDefault();
      const fd = new FormData(e.target);
      const body = Object.fromEntries(fd.entries());
      body.action = 'create_officer';
      const res = await window.GidaOnline.api('/api/admin.php', { method: 'POST', body });
      showAlert(res.ok ? 'success' : 'danger', res.message || res.error);
      if (res.ok) {
        e.target.reset();
        function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
      }
    }
  });

  function renderUsers() {
    const el = document.getElementById('adm-users-table');
    if (!el || !state.users) return;
    if (!state.users.length) {
      el.innerHTML = '<p class="text-muted">No registered users yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>User ID</th><th>Name &amp; Contact</th><th>Location</th><th>Guarantors</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.users.map((u) => `<tr>
        <td><strong>${esc(u.user_code)}</strong><br><span class="text-small text-muted">${esc(u.created_at)}</span></td>
        <td><strong>${esc(u.full_name)}</strong><br><span class="text-small">${esc(u.phone)} &middot; ${esc(u.email)}</span></td>
        <td class="text-small">${esc(u.lga)}, ${esc(u.state)}</td>
        <td class="text-small">
          1. ${esc(u.guarantor1_name || '—')} (${esc(u.guarantor1_phone || '—')})<br>
          2. ${esc(u.guarantor2_name || '—')} (${esc(u.guarantor2_phone || '—')})
        </td>
        <td><span class="badge badge-${u.status === 'active' ? 'success' : 'danger'}">${esc(u.status)}</span></td>
        <td><button type="button" class="btn btn-outline btn-sm adm-user-toggle" data-id="${u.id}" data-status="${u.status === 'active' ? 'suspended' : 'active'}">${u.status === 'active' ? 'Suspend' : 'Activate'}</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderTaxes() {
    const el = document.getElementById('adm-taxes-table');
    if (!el || !state.tax_rules) return;
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Tax / Charge</th><th>Authority</th><th>Rate / Amount</th><th>Applies To</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.tax_rules.map((t) => `<tr>
        <td><strong>${esc(t.name)}</strong><br><span class="text-small text-muted">${esc(t.description)}</span></td>
        <td class="text-small">${esc(t.authority_name)}</td>
        <td><strong>${t.charge_type === 'percentage' ? t.amount_or_rate + '%' : window.GidaOnline.formatNaira(t.amount_or_rate)}</strong></td>
        <td class="text-small">${esc(t.applies_to)}</td>
        <td><span class="badge badge-${Number(t.is_active) === 1 ? 'success' : 'neutral'}">${Number(t.is_active) === 1 ? 'Active' : 'Inactive'}</span></td>
        <td><button type="button" class="btn btn-danger btn-sm adm-del-tax" data-id="${t.id}">Delete</button></td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  function renderUserTransactions() {
    const el = document.getElementById('adm-user-txns-table');
    if (!el || !state.user_transactions) return;
    if (!state.user_transactions.length) {
      el.innerHTML = '<p class="text-muted">No citizen property transactions yet.</p>';
      return;
    }
    el.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Ref &amp; User</th><th>Property</th><th>Total Payable</th><th>Status</th><th>Action</th></tr></thead><tbody>
      ${state.user_transactions.map((t) => `<tr>
        <td><strong>${esc(t.transaction_ref)}</strong><br><span class="text-small">${esc(t.user_code)} — ${esc(t.user_name)}</span></td>
        <td class="text-small">${esc(t.registry_code)} — ${esc(t.property_title)}</td>
        <td><strong>${window.GidaOnline.formatNaira(t.total_payable)}</strong><br><span class="text-small text-muted">Taxes: ${window.GidaOnline.formatNaira(t.total_taxes)}</span></td>
        <td><span class="badge badge-${t.payment_status === 'verified' ? 'success' : (t.payment_status === 'failed' ? 'danger' : 'warning')}">${esc(t.payment_status)}</span></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary btn-sm adm-utxn-btn" data-id="${t.id}" data-status="verified">Verify</button>
          <button type="button" class="btn btn-danger btn-sm adm-utxn-btn" data-id="${t.id}" data-status="failed">Fail</button>
        </td>
      </tr>`).join('')}
    </tbody></table></div>`;
  }

  refresh();
})();
