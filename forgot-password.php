<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Csrf.php';
require_once __DIR__ . '/app/Validator.php';
require_once __DIR__ . '/app/Helpers.php';
require_once __DIR__ . '/app/Audit.php';

if (Auth::user()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $identifier = Validator::cleanString($_POST['identifier'] ?? '', 160);
    $nin = Validator::normalizeNin((string)($_POST['nin'] ?? ''));
    $newPass = (string)($_POST['new_password'] ?? '');
    $confirmPass = (string)($_POST['confirm_password'] ?? '');

    if ($identifier === '' || !Validator::isValidNin($nin) || strlen($newPass) < 6) {
        $error = 'Please enter your registered Email or User ID, your 11-digit NIN, and a new password (at least 6 characters).';
    } elseif ($newPass !== $confirmPass) {
        $error = 'New password and confirmation password do not match.';
    } else {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, user_code, full_name, nin FROM users WHERE LOWER(email) = LOWER(?) OR UPPER(user_code) = UPPER(?) LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || $user['nin'] !== $nin) {
            $error = 'No account matched that Email / User ID and 11-digit NIN combination.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, (int)$user['id']]);
            Audit::log('tenant', (int)$user['id'], $user['full_name'], 'user_password_reset', 'user', $user['user_code']);
            $success = 'Password updated successfully for ' . $user['user_code'] . '. You can now sign in.';
        }
    }
}

$pageTitle = 'Reset Password — GidaOnline KSHRA';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="panel">
      <span class="eyebrow">Account Recovery</span>
      <h1>Forgot Password</h1>
      <p class="text-small text-muted">Verify your registered Email or User ID along with your 11-digit NIN to set a new password.</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
      <?php endif; ?>
      <?php if ($success !== ''): ?>
        <div class="alert alert-success">
          <?= e($success) ?><br>
          <a href="/index.php?mode=login" class="btn btn-primary btn-sm" style="margin-top:10px;">Sign In Now</a>
        </div>
      <?php endif; ?>

      <form method="post" action="/forgot-password.php">
        <?= Csrf::field() ?>
        <div class="form-group" style="margin-bottom:14px;">
          <label for="fp-id">Registered Email or User ID (e.g. GDO-2026-000002) <span class="required-mark">*</span></label>
          <input type="text" id="fp-id" name="identifier" class="form-control" required value="<?= e($_POST['identifier'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:14px;">
          <label for="fp-nin">11-Digit NIN <span class="required-mark">*</span></label>
          <input type="text" id="fp-nin" name="nin" class="form-control" maxlength="11" required value="<?= e($_POST['nin'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:14px;">
          <label for="fp-new">New Password (min. 6 characters) <span class="required-mark">*</span></label>
          <input type="password" id="fp-new" name="new_password" class="form-control" minlength="6" required>
        </div>
        <div class="form-group" style="margin-bottom:18px;">
          <label for="fp-conf">Confirm New Password <span class="required-mark">*</span></label>
          <input type="password" id="fp-conf" name="confirm_password" class="form-control" minlength="6" required>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <button type="submit" class="btn btn-primary" style="flex:1;">Reset Password</button>
          <a href="/index.php?mode=login" class="btn btn-outline">Back to Sign In</a>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
