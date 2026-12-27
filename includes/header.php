<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/Helpers.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Auth.php';

$pageTitle = $pageTitle ?? APP_FULL_TITLE;
$citizenUser = Auth::user();
$officerUser = Auth::officer();
$isAdminPage = str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <meta name="theme-color" content="#065F46">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="KanoHome">
  <link rel="manifest" href="/manifest.webmanifest?v=4">
  <link rel="apple-touch-icon" href="/assets/images/icon-192.png?v=4">
  <link rel="icon" type="image/png" href="/assets/images/icon-192.png?v=4">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/main.css">
  <link rel="stylesheet" href="/assets/css/print.css">
  <script src="/assets/js/app.js"></script>
</head>
<body>
  <a href="#main-content" class="skip-link">Skip to main content</a>

  <?php if (!$isAdminPage): ?>
  <!-- MANDATORY PWA INSTALLATION GATE -->
  <div id="pwa-install-gate" style="display:none;position:fixed;inset:0;z-index:9999;background:linear-gradient(135deg,#020617 0%,#022C22 50%,#065F46 100%);color:#FFFFFF;padding:24px;overflow-y:auto;align-items:center;justify-content:center;">
    <div style="max-width:460px;width:100%;margin:auto;background:rgba(15,23,42,0.92);border:1px solid rgba(251,191,36,0.45);border-radius:18px;padding:32px 26px;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,0.45);">
      <img src="/assets/images/logo.jpg" alt="Kano Homes Online" style="width:92px;height:92px;border-radius:50%;margin:0 auto 16px;border:3px solid #FBBF24;background:#FFFFFF;object-fit:contain;">
      <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:rgba(251,191,36,0.16);border:1px solid rgba(251,191,36,0.5);color:#FDE68A;font-size:0.75rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;margin-bottom:12px;">
        Official Mobile &amp; Desktop App
      </span>
      <h1 style="color:#FFFFFF;font-size:1.65rem;margin-bottom:10px;">Kano Homes Online</h1>
      <p style="color:#CBD5E1;font-size:0.93rem;margin-bottom:22px;">
        Install the official Kano State Housing &amp; Tenancy Regulatory App on your device to register, search verified properties, and manage your Citizen ID.
      </p>

      <button type="button" id="pwa-install-btn" class="btn btn-gold btn-lg" style="width:100%;margin-bottom:12px;">
        INSTALL APP
      </button>

      <div id="pwa-ios-guide" style="display:none;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.2);border-radius:10px;padding:14px;text-align:left;font-size:0.86rem;color:#E2E8F0;margin-bottom:12px;">
        <strong style="color:#FDE68A;display:block;margin-bottom:6px;">Install on iPhone / iPad:</strong>
        1. Tap the <strong>Share</strong> icon in Safari.<br>
        2. Scroll down and tap <strong>Add to Home Screen</strong>.<br>
        3. Open <strong>Kano Homes</strong> from your Home Screen.
        <button type="button" id="pwa-ios-done-btn" class="btn btn-primary btn-sm" style="width:100%;margin-top:10px;">I Have Added It to Home Screen</button>
      </div>

      <div id="pwa-install-status" style="font-size:0.82rem;color:#FDE68A;min-height:20px;"></div>
    </div>
  </div>
  <script>
  (function () {
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/sw.js').catch(() => {});
    }

    const gate = document.getElementById('pwa-install-gate');
    const installBtn = document.getElementById('pwa-install-btn');
    const iosGuide = document.getElementById('pwa-ios-guide');
    const iosDoneBtn = document.getElementById('pwa-ios-done-btn');
    const statusEl = document.getElementById('pwa-install-status');

    function isInstalled() {
      return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true
        || new URLSearchParams(window.location.search).get('pwa') === '1'
        || localStorage.getItem('kho_pwa_installed') === '1';
    }

    function unlockApp() {
      localStorage.setItem('kho_pwa_installed', '1');
      gate.style.display = 'none';
      document.body.style.overflow = '';
    }

    if (isInstalled()) {
      localStorage.setItem('kho_pwa_installed', '1');
      return;
    }

    gate.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    let deferredPrompt = null;
    window.addEventListener('beforeinstallprompt', (e) => {
      e.preventDefault();
      deferredPrompt = e;
      statusEl.textContent = 'Ready to install on your device.';
    });

    window.addEventListener('appinstalled', () => {
      unlockApp();
    });

    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    if (isIOS) {
      iosGuide.style.display = 'block';
    }

    installBtn.addEventListener('click', async () => {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        const choice = await deferredPrompt.userChoice;
        deferredPrompt = null;
        if (choice && choice.outcome === 'accepted') {
          statusEl.textContent = 'Installing Kano Homes Online...';
          unlockApp();
        } else {
          statusEl.textContent = 'Installation is required to continue. Please click INSTALL APP.';
        }
      } else if (isIOS) {
        iosGuide.style.display = 'block';
        statusEl.textContent = 'Follow the 3 Safari steps above to install.';
      } else {
        statusEl.textContent = 'Use your browser menu (⋮ or ⊕ in the address bar) → "Install Kano Homes Online".';
      }
    });

    if (iosDoneBtn) {
      iosDoneBtn.addEventListener('click', unlockApp);
    }
  })();
  </script>
  <?php endif; ?>

  <div class="gov-topbar">
    <div class="container gov-topbar-inner">
      <div class="gov-topbar-brand">
        <span class="gov-seal-dot" aria-hidden="true"></span>
        <span><?= e(AUTHORITY_NAME) ?></span>
      </div>
      <div class="gov-topbar-links">
        <span>Regulatory Desk: <strong><?= e(AUTHORITY_HELPLINE) ?></strong></span>
        <?php if ($citizenUser && !$isAdminPage): ?>
          <span>ID: <strong style="color:#FDE68A;"><?= e($citizenUser['user_code']) ?></strong></span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <header class="site-header">
    <div class="container site-header-inner">
      <a href="<?= $citizenUser ? '/dashboard.php' : '/index.php' ?>" class="brand-link">
        <img src="/assets/images/logo.jpg" alt="Kano Homes — GidaOnline Logo" style="width:48px;height:48px;object-fit:contain;border-radius:50%;background:#FFFFFF;border:1px solid var(--border);flex-shrink:0;">
        <div>
          <span class="brand-text-main">Kano Homes Online</span>
          <span class="brand-text-sub">State Tenancy &amp; Housing Regulatory Portal</span>
        </div>
      </a>

      <?php if (!$isAdminPage): ?>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <?php if ($citizenUser): ?>
            <a href="/dashboard.php" class="btn btn-outline btn-sm">Property Search</a>
            <a href="/account.php" class="btn btn-outline btn-sm">My Account &amp; Records</a>
            <a href="/logout.php" class="btn btn-navy btn-sm">Sign Out</a>
          <?php else: ?>
            <span class="badge badge-success">Official Housing Registry</span>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <main id="main-content">
