/* Global GidaOnline Client Utilities */
(function () {
  const SAVED_KEY = 'gidaonline_saved_props';
  const COMPARE_KEY = 'gidaonline_compare_props';

  function getIds(key) {
    try {
      const parsed = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : [];
    } catch {
      return [];
    }
  }

  function setIds(key, ids) {
    localStorage.setItem(key, JSON.stringify([...new Set(ids)]));
    syncSavedAndCompareUI();
  }

  function syncSavedAndCompareUI() {
    const saved = getIds(SAVED_KEY);
    const compare = getIds(COMPARE_KEY);

    const navSavedCount = document.getElementById('nav-saved-count');
    if (navSavedCount) {
      navSavedCount.textContent = String(saved.length);
    }

    document.querySelectorAll('[data-save-prop]').forEach((btn) => {
      const id = Number(btn.getAttribute('data-save-prop'));
      const isSaved = saved.includes(id);
      btn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
      btn.textContent = isSaved ? 'Saved' : 'Save';
      btn.classList.toggle('btn-navy', isSaved);
      btn.classList.toggle('btn-outline', !isSaved);
    });

    document.querySelectorAll('[data-compare-prop]').forEach((btn) => {
      const id = Number(btn.getAttribute('data-compare-prop'));
      const isCmp = compare.includes(id);
      btn.setAttribute('aria-pressed', isCmp ? 'true' : 'false');
      btn.textContent = isCmp ? 'Comparing' : 'Compare';
      btn.classList.toggle('btn-gold', isCmp);
      btn.classList.toggle('btn-outline', !isCmp);
    });

    const dock = document.getElementById('compare-dock');
    const dockCount = document.getElementById('compare-dock-count');
    if (dock && dockCount) {
      dockCount.textContent = String(compare.length);
      dock.classList.toggle('is-visible', compare.length > 0);
    }
  }

  window.GidaOnline = {
    csrfToken() {
      const meta = document.querySelector('meta[name="csrf-token"]');
      return meta ? meta.getAttribute('content') : '';
    },
    async api(url, options = {}) {
      const headers = Object.assign({
        'X-CSRF-Token': this.csrfToken(),
      }, options.headers || {});
      if (!(options.body instanceof FormData) && options.body && typeof options.body === 'object') {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(options.body);
      }
      const res = await fetch(url, Object.assign({}, options, { headers }));
      const data = await res.json().catch(() => ({ ok: false, error: 'Invalid server response.' }));
      if (!res.ok && !data.error) {
        data.error = 'Request failed with status ' + res.status;
      }
      return data;
    },
    getSavedIds: () => getIds(SAVED_KEY),
    getCompareIds: () => getIds(COMPARE_KEY),
    toggleSaved(id) {
      const ids = getIds(SAVED_KEY);
      const num = Number(id);
      if (ids.includes(num)) {
        setIds(SAVED_KEY, ids.filter((x) => x !== num));
      } else {
        setIds(SAVED_KEY, [...ids, num]);
      }
    },
    toggleCompare(id) {
      const ids = getIds(COMPARE_KEY);
      const num = Number(id);
      if (ids.includes(num)) {
        setIds(COMPARE_KEY, ids.filter((x) => x !== num));
      } else {
        if (ids.length >= 3) {
          alert('You can compare up to 3 properties at a time.');
          return;
        }
        setIds(COMPARE_KEY, [...ids, num]);
      }
    },
    clearCompare() {
      setIds(COMPARE_KEY, []);
    },
    formatNaira(amount) {
      return '₦' + Number(amount || 0).toLocaleString('en-NG');
    },
  };

  document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('nav-toggle');
    const nav = document.getElementById('primary-nav');
    if (toggle && nav) {
      toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    document.addEventListener('click', (e) => {
      const saveBtn = e.target.closest('[data-save-prop]');
      if (saveBtn) {
        e.preventDefault();
        window.GidaOnline.toggleSaved(saveBtn.getAttribute('data-save-prop'));
      }
      const cmpBtn = e.target.closest('[data-compare-prop]');
      if (cmpBtn) {
        e.preventDefault();
        window.GidaOnline.toggleCompare(cmpBtn.getAttribute('data-compare-prop'));
      }
    });

    const clearBtn = document.getElementById('compare-clear-btn');
    if (clearBtn) {
      clearBtn.addEventListener('click', () => window.GidaOnline.clearCompare());
    }

    syncSavedAndCompareUI();
    window.addEventListener('storage', syncSavedAndCompareUI);
  });
})();
