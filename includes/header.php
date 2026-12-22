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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/main.css">
  <link rel="stylesheet" href="/assets/css/print.css">
  <script src="/assets/js/app.js"></script>
</head>
<body>
  <a href="#main-content" class="skip-link">Skip to main content</a>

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
