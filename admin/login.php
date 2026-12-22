<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/Helpers.php';

if (Auth::officer()) {
    header('Location: /admin/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $res = Auth::loginOfficer((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
    if ($res['ok']) {
        header('Location: /admin/dashboard.php');
        exit;
    }
    $error = $res['error'];
}

$pageTitle = 'Government Authority Staff Login — GidaOnline KSHRA';
$activeNav = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:560px;">
    <div class="panel">
      <span class="eyebrow">Restricted Government Operations</span>
      <h1>KSHRA Officer Portal Sign In</h1>
      <p class="text-muted text-small">Authorised access for State Tenancy Registrars, Compliance Officers, Finance Officers, and System Administrators.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="/admin/login.php">
        <?= Csrf::field() ?>
        <div class="form-group" style="margin-bottom:14px;">
          <label for="adm-email">Official Staff Email</label>
          <input type="email" id="adm-email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:18px;">
          <label for="adm-pass">Password</label>
          <input type="password" id="adm-pass" name="password" class="form-control" required>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
          <button type="submit" class="btn btn-navy" style="flex:1;">Authenticate &amp; Open Admin Console</button>
          <a href="/index.php" class="btn btn-outline">Public Portal</a>
        </div>
      </form>

      <div class="alert alert-info text-small" style="margin-bottom:0;">
        <strong>Admin Login:</strong><br>
        &bull; Super Admin: <code>admina123@gmail.com</code> / Password: <code>123456</code><br>
        <span class="text-muted">Other staff roles (Password: <code>Password@2026</code>): <code>registrar@gidaonline.kano.gov.ng</code>, <code>compliance@gidaonline.kano.gov.ng</code>, <code>finance@gidaonline.kano.gov.ng</code></span>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
