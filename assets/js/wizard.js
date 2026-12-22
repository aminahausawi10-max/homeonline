(function () {
  const form = document.getElementById('wizard-form');
  if (!form) return;

  const DRAFT_KEY = 'gidaonline_active_draft_token';
  const draftInput = document.getElementById('wiz-draft-token');
  const initialPropInput = document.getElementById('wiz-initial-prop');
  const alertBox = document.getElementById('wizard-alert-box');
  const trackingEl = document.getElementById('wiz-tracking-id');
  const autosaveEl = document.getElementById('wiz-autosave-status');
  const payBadgeEl = document.getElementById('wiz-payment-badge');
  const payRefTextEl = document.getElementById('w-payment-ref-text');

  let currentStep = 1;
  let appData = null;
  let autosaveTimer = null;

  function showAlert(type, msg) {
    alertBox.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
    alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function clearAlert() {
    alertBox.innerHTML = '';
  }

  function updateSummaryTotals() {
    const sel = document.getElementById('w-property-id');
    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;
    const rent = Number(opt.getAttribute('data-rent') || 0);
    const total = rent + 10000;
    document.getElementById('w-sum-title').textContent = opt.getAttribute('data-title') || '';
    document.getElementById('w-sum-landlord').textContent = opt.getAttribute('data-landlord') || '';
    document.getElementById('w-sum-rent').textContent = window.GidaOnline.formatNaira(rent);
    document.getElementById('w-sum-total').textContent = window.GidaOnline.formatNaira(total);
  }

  function populateForm(app) {
    appData = app;
    draftInput.value = app.draft_token;
    localStorage.setItem(DRAFT_KEY, app.draft_token);
    trackingEl.textContent = app.tracking_id;

    // Update URL cleanly so refresh preserves draft
    const url = new URL(window.location.href);
    url.searchParams.set('draft', app.draft_token);
    window.history.replaceState({}, '', url.toString());

    const map = {
      'w-property-id': app.property_id,
      'w-payment-method': app.payment_method || 'Bank Transfer',
      'w-start-date': app.tenancy_start_date || '',
      'w-duration': app.tenancy_duration_months || 12,
      'w-tenant-name': app.tenant_full_name || '',
      'w-tenant-phone': app.tenant_phone || '',
      'w-tenant-email': app.tenant_email || '',
      'w-tenant-nin': app.tenant_nin || '',
      'w-tenant-occ': app.tenant_occupation || '',
      'w-tenant-curr-addr': app.tenant_current_address || '',
      'w-tenant-work-addr': app.tenant_workplace_address || '',
      'w-emp-name': app.employer_name || '',
      'w-emp-dept': app.workplace_department || '',
      'w-sup-name': app.supervisor_name || '',
      'w-sup-phone': app.supervisor_phone || '',
      'w-marital': app.marital_status || '',
      'w-dependents': app.dependents_count ?? 0,
      'w-spouse-name': app.spouse_name || '',
      'w-spouse-phone': app.spouse_phone || '',
      'w-nok1-name': app.nok1_name || '',
      'w-nok1-rel': app.nok1_relationship || '',
      'w-nok1-phone': app.nok1_phone || '',
      'w-nok1-addr': app.nok1_address || '',
      'w-nok2-name': app.nok2_name || '',
      'w-nok2-rel': app.nok2_relationship || '',
      'w-nok2-phone': app.nok2_phone || '',
      'w-nok2-addr': app.nok2_address || '',
      'w-gua-name': app.guarantor_name || '',
      'w-gua-rel': app.guarantor_relationship || '',
      'w-gua-phone': app.guarantor_phone || '',
      'w-gua-nin': app.guarantor_nin || '',
      'w-gua-work': app.guarantor_workplace || '',
      'w-gua-addr': app.guarantor_address || '',
      'w-digital-sig': app.digital_signature || '',
    };

    Object.entries(map).forEach(([id, val]) => {
      const el = document.getElementById(id);
      if (el && val !== null && val !== undefined) {
        el.value = String(val);
      }
    });

    document.getElementById('w-laws-agreed').checked = Number(app.laws_agreed) === 1;
    document.getElementById('w-consent').checked = Number(app.consent_confirmed) === 1;

    if (app.tenant_photo_path) {
      const img = document.getElementById('w-passport-preview');
      img.src = app.tenant_photo_path;
      img.style.display = 'block';
      document.getElementById('w-passport-placeholder').style.display = 'none';
    }

    updatePaymentUI(app);
    updateSummaryTotals();
  }

  function updatePaymentUI(app) {
    const status = app.payment_status || 'unpaid';
    payBadgeEl.className = 'badge ' + (status === 'verified' ? 'badge-success' : (status === 'pending_verification' ? 'badge-warning' : 'badge-neutral'));
    payBadgeEl.textContent = 'Payment: ' + status.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());

    if (app.payment_reference) {
      payRefTextEl.innerHTML = `Reference: <strong>${app.payment_reference}</strong> (${app.payment_provider || 'treasury'})`;
    } else {
      payRefTextEl.textContent = 'No payment reference generated yet.';
    }
  }

  function collectFormPayload(step, validate, action = 'save_step') {
    const fd = new FormData(form);
    const payload = Object.fromEntries(fd.entries());
    payload.draft_token = draftInput.value;
    payload.step = step;
    payload.validate = validate;
    payload.action = action;
    payload.laws_agreed = document.getElementById('w-laws-agreed').checked ? 1 : 0;
    payload.consent_confirmed = document.getElementById('w-consent').checked ? 1 : 0;
    return payload;
  }

  function goToStep(step) {
    currentStep = Math.max(1, Math.min(8, step));
    document.querySelectorAll('.wizard-pane').forEach((pane) => {
      pane.style.display = Number(pane.getAttribute('data-step-pane')) === currentStep ? 'block' : 'none';
    });
    document.querySelectorAll('[data-step-tab]').forEach((tab) => {
      const tStep = Number(tab.getAttribute('data-step-tab'));
      tab.classList.toggle('is-active', tStep === currentStep);
      tab.classList.toggle('is-complete', tStep < currentStep);
    });

    document.getElementById('wiz-prev-btn').style.display = currentStep === 1 ? 'none' : 'inline-flex';
    document.getElementById('wiz-next-btn').style.display = currentStep === 8 ? 'none' : 'inline-flex';
    document.getElementById('wiz-submit-btn').style.display = currentStep === 8 ? 'inline-flex' : 'none';

    if (currentStep === 8) {
      renderReviewSummary();
    }
  }

  function renderReviewSummary() {
    const fd = new FormData(form);
    const d = Object.fromEntries(fd.entries());
    const sel = document.getElementById('w-property-id');
    const propText = sel.options[sel.selectedIndex]?.textContent || '';
    document.getElementById('w-review-summary').innerHTML = `
      <div class="grid-2" style="gap:16px;font-size:0.9rem;">
        <div>
          <strong>Property &amp; Payment</strong><br>
          Property: ${propText}<br>
          Payment Ref: ${(appData && appData.payment_reference) || 'Pending'} (${(appData && appData.payment_status) || 'unpaid'})<br>
          Lease Start: ${d.tenancy_start_date || '—'} (${d.tenancy_duration_months || 12} months)
        </div>
        <div>
          <strong>Primary Tenant</strong><br>
          ${d.tenant_full_name || '—'} · NIN: ${d.tenant_nin || '—'}<br>
          ${d.tenant_phone || '—'} · ${d.tenant_email || '—'}<br>
          Workplace: ${d.employer_name || '—'} (${d.workplace_department || '—'})
        </div>
        <div>
          <strong>Family &amp; Next-of-Kin</strong><br>
          Marital Status: ${d.marital_status || '—'} (Dependents: ${d.dependents_count || 0})<br>
          NOK 1: ${d.nok1_name || '—'} (${d.nok1_relationship || '—'}, ${d.nok1_phone || '—'})<br>
          NOK 2: ${d.nok2_name || '—'} (${d.nok2_relationship || '—'}, ${d.nok2_phone || '—'})
        </div>
        <div>
          <strong>Legal Guarantor (Surety)</strong><br>
          ${d.guarantor_name || '—'} (${d.guarantor_relationship || '—'})<br>
          NIN: ${d.guarantor_nin || '—'} · Phone: ${d.guarantor_phone || '—'}<br>
          Address: ${d.guarantor_address || '—'}
        </div>
      </div>
    `;
  }

  async function saveDraft(validate = false) {
    if (!draftInput.value) return { ok: false };
    autosaveEl.textContent = 'Saving draft...';
    const res = await window.GidaOnline.api('/api/wizard.php', {
      method: 'POST',
      body: collectFormPayload(currentStep, validate, 'save_step'),
    });
    if (res.ok) {
      appData = res.application;
      autosaveEl.textContent = 'Draft saved at ' + new Date().toLocaleTimeString();
      updatePaymentUI(appData);
    } else {
      autosaveEl.textContent = 'Validation notice';
    }
    return res;
  }

  async function initWizard() {
    const urlParams = new URLSearchParams(window.location.search);
    const tokenFromUrl = urlParams.get('draft') || draftInput.value || localStorage.getItem(DRAFT_KEY);

    if (tokenFromUrl) {
      const existing = await window.GidaOnline.api('/api/wizard.php?draft=' + encodeURIComponent(tokenFromUrl));
      if (existing.ok && existing.application) {
        populateForm(existing.application);
        // Check if returning from Paystack callback
        if (urlParams.get('payment_callback') === '1' && existing.application.payment_reference) {
          const v = await window.GidaOnline.api('/api/payment.php?action=verify&reference=' + encodeURIComponent(existing.application.payment_reference));
          if (v.ok && v.status === 'verified') {
            showAlert('success', 'Payment verified directly with Paystack! You may proceed with your application.');
          } else {
            showAlert('warning', v.message || 'Payment verification pending.');
          }
        }
        goToStep(Number(existing.application.current_step || 1));
        return;
      }
    }

    const propId = Number(initialPropInput.value || document.getElementById('w-property-id').value);
    const created = await window.GidaOnline.api('/api/wizard.php', {
      method: 'POST',
      body: { action: 'init_draft', property_id: propId },
    });
    if (created.ok && created.application) {
      populateForm(created.application);
      goToStep(1);
    } else {
      showAlert('danger', created.error || 'Unable to initialize registration draft.');
    }
  }

  // Event bindings
  document.getElementById('w-property-id').addEventListener('change', () => {
    updateSummaryTotals();
    saveDraft(false);
  });

  form.addEventListener('input', () => {
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(() => saveDraft(false), 900);
  });

  document.getElementById('w-init-payment-btn').addEventListener('click', async () => {
    clearAlert();
    await saveDraft(false);
    const res = await window.GidaOnline.api('/api/payment.php', {
      method: 'POST',
      body: {
        draft_token: draftInput.value,
        payment_method: document.getElementById('w-payment-method').value,
        payer_email: document.getElementById('w-tenant-email').value,
      },
    });
    if (!res.ok) {
      showAlert('danger', res.error || 'Payment initialization failed.');
      return;
    }
    if (res.requires_redirect && res.authorization_url) {
      window.location.href = res.authorization_url;
      return;
    }
    appData.payment_reference = res.reference;
    appData.payment_provider = res.provider;
    appData.payment_status = res.payment_status;
    updatePaymentUI(appData);
    showAlert('warning', `Invoice Reference <strong>${res.reference}</strong> generated. ${res.notice}`);
  });

  document.getElementById('w-passport-file').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const statusEl = document.getElementById('w-passport-status');
    statusEl.textContent = 'Uploading securely...';
    const fd = new FormData();
    fd.append('action', 'upload_passport');
    fd.append('draft_token', draftInput.value);
    fd.append('passport_photo', file);
    const res = await window.GidaOnline.api('/api/wizard.php', { method: 'POST', body: fd });
    if (res.ok) {
      const img = document.getElementById('w-passport-preview');
      img.src = res.path;
      img.style.display = 'block';
      document.getElementById('w-passport-placeholder').style.display = 'none';
      statusEl.textContent = 'Passport photo uploaded.';
    } else {
      statusEl.textContent = res.error || 'Upload failed.';
    }
  });

  document.getElementById('wiz-next-btn').addEventListener('click', async () => {
    clearAlert();
    const res = await saveDraft(true);
    if (!res.ok) {
      const details = res.errors ? '<ul style="margin:6px 0 0 18px;">' + Object.values(res.errors).map((m) => `<li>${m}</li>`).join('') + '</ul>' : '';
      showAlert('danger', (res.error || 'Please verify required fields.') + details);
      return;
    }
    goToStep(currentStep + 1);
  });

  document.getElementById('wiz-prev-btn').addEventListener('click', () => {
    clearAlert();
    goToStep(currentStep - 1);
  });

  document.getElementById('wiz-save-draft-btn').addEventListener('click', async () => {
    clearAlert();
    const res = await saveDraft(false);
    if (res.ok) {
      showAlert('success', `Draft saved! Resume anytime using Tracking ID <strong>${appData.tracking_id}</strong>.`);
    }
  });

  document.querySelectorAll('[data-step-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
      const target = Number(tab.getAttribute('data-step-tab'));
      if (target <= currentStep) {
        clearAlert();
        goToStep(target);
      }
    });
  });

  document.getElementById('wiz-copy-resume-btn').addEventListener('click', () => {
    navigator.clipboard?.writeText(window.location.href);
    showAlert('info', 'Resume link copied to clipboard: <code>' + window.location.href + '</code>');
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearAlert();
    const res = await window.GidaOnline.api('/api/wizard.php', {
      method: 'POST',
      body: collectFormPayload(8, true, 'submit_final'),
    });
    if (!res.ok) {
      const details = res.errors ? '<ul style="margin:6px 0 0 18px;">' + Object.values(res.errors).map((m) => `<li>${m}</li>`).join('') + '</ul>' : '';
      showAlert('danger', (res.error || 'Submission failed.') + details);
      return;
    }
    localStorage.removeItem(DRAFT_KEY);
    window.location.href = '/certificate.php?id=' + encodeURIComponent(res.application.tracking_id);
  });

  initWizard();
})();
