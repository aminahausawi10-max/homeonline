<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Csrf.php';
require_once __DIR__ . '/app/Validator.php';
require_once __DIR__ . '/app/Uploader.php';
require_once __DIR__ . '/app/Helpers.php';

if (Auth::user()) {
    header('Location: /dashboard.php');
    exit;
}

$statesLgas = nigerian_states_lgas();
$error = '';
$mode = ($_POST['auth_mode'] ?? ($_GET['mode'] ?? 'register')) === 'login' ? 'login' : 'register';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    if ($mode === 'login') {
        $res = Auth::loginUser((string)($_POST['identifier'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($res['ok']) {
            header('Location: /dashboard.php');
            exit;
        }
        $error = $res['error'];
    } else {
        $fullName = Validator::cleanString($_POST['full_name'] ?? '', 140);
        $phone = Validator::cleanString($_POST['phone'] ?? '', 30);
        $email = Validator::cleanString($_POST['email'] ?? '', 160);
        $address = Validator::cleanString($_POST['residential_address'] ?? '', 250);
        $state = Validator::cleanString($_POST['state'] ?? '', 60);
        $lga = Validator::cleanString($_POST['lga'] ?? '', 80);
        $nin = Validator::normalizeNin((string)($_POST['nin'] ?? ''));
        $g1Name = Validator::cleanString($_POST['guarantor1_name'] ?? '', 140);
        $g1Phone = Validator::cleanString($_POST['guarantor1_phone'] ?? '', 30);
        $g1Rel = Validator::cleanString($_POST['guarantor1_relationship'] ?? '', 60);
        $g1Addr = Validator::cleanString($_POST['guarantor1_address'] ?? '', 250);
        $g2Name = Validator::cleanString($_POST['guarantor2_name'] ?? '', 140);
        $g2Phone = Validator::cleanString($_POST['guarantor2_phone'] ?? '', 30);
        $g2Rel = Validator::cleanString($_POST['guarantor2_relationship'] ?? '', 60);
        $g2Addr = Validator::cleanString($_POST['guarantor2_address'] ?? '', 250);
        $password = (string)($_POST['password'] ?? '');

        if (
            $fullName === '' || !Validator::isValidNigerianPhone($phone) || !Validator::isValidEmail($email)
            || $address === '' || $state === '' || $lga === '' || !Validator::isValidNin($nin)
            || $g1Name === '' || !Validator::isValidNigerianPhone($g1Phone) || $g1Rel === '' || $g1Addr === ''
            || $g2Name === '' || !Validator::isValidNigerianPhone($g2Phone) || $g2Rel === '' || $g2Addr === ''
            || strlen($password) < 6
        ) {
            $error = 'Please complete all required fields, including your 11-digit NIN, both Guarantors (Name, Phone, Relationship, Address), and a Password (min. 6 characters).';
        } else {
            $photoPath = '';
            if (!empty($_FILES['user_photo']['name']) && ($_FILES['user_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = Uploader::storeImage($_FILES['user_photo'], 'passports');
                if ($up['ok']) {
                    $photoPath = $up['path'];
                }
            }
            $res = Auth::registerUser([
                'full_name'               => $fullName,
                'phone'                   => $phone,
                'email'                   => $email,
                'residential_address'     => $address,
                'state'                   => $state,
                'lga'                     => $lga,
                'nin'                     => $nin,
                'photo_path'              => $photoPath,
                'guarantor1_name'         => $g1Name,
                'guarantor1_phone'        => $g1Phone,
                'guarantor1_relationship' => $g1Rel,
                'guarantor1_address'      => $g1Addr,
                'guarantor2_name'         => $g2Name,
                'guarantor2_phone'        => $g2Phone,
                'guarantor2_relationship' => $g2Rel,
                'guarantor2_address'      => $g2Addr,
                'password'                => $password,
            ]);
            if ($res['ok']) {
                header('Location: /dashboard.php?welcome=1');
                exit;
            }
            $error = $res['error'];
        }
    }
}

$pageTitle = 'Citizen Registration & Access — Kano Homes Online';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm">
  <div class="container" style="max-width:780px;">
    <div class="hero-card" style="padding:28px 32px;margin-bottom:24px;">
      <span class="hero-kicker">Mandatory Citizen Registration</span>
      <h1 style="font-size:1.85rem;margin-bottom:8px;">Welcome to Kano Homes Online Housing &amp; Tenancy Portal</h1>
      <p class="hero-lead" style="margin-bottom:0;font-size:0.96rem;">
        Register once to receive your unique State User ID (e.g. <code>GDO-2026-000001</code>), search verified properties, view transparent government tax breakdowns, and manage your tenancy records.
      </p>
    </div>

    <div class="panel">
      <div style="display:flex;gap:8px;margin-bottom:20px;border-bottom:1px solid var(--border);padding-bottom:14px;">
        <button type="button" class="btn <?= $mode === 'register' ? 'btn-primary' : 'btn-outline' ?>" id="tab-register-btn" style="flex:1;">New User Registration</button>
        <button type="button" class="btn <?= $mode === 'login' ? 'btn-primary' : 'btn-outline' ?>" id="tab-login-btn" style="flex:1;">Returning User Sign In</button>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger" id="reg-error-alert"><?= e($error) ?></div>
        <script>document.getElementById('reg-error-alert')?.scrollIntoView({behavior:'smooth',block:'center'});</script>
      <?php endif; ?>

      <!-- REGISTRATION FORM -->
      <form method="post" action="/index.php" enctype="multipart/form-data" id="citizen-register-form" style="display:<?= $mode === 'register' ? 'block' : 'none' ?>;">
        <?= Csrf::field() ?>
        <input type="hidden" name="auth_mode" value="register">

        <div class="form-grid" style="margin-bottom:14px;">
          <div class="form-group">
            <label for="reg-name">Full Legal Name <span class="required-mark">*</span></label>
            <input type="text" id="reg-name" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="e.g. Ibrahim Musa Abdullahi">
          </div>
          <div class="form-group">
            <label for="reg-phone">Phone Number <span class="required-mark">*</span></label>
            <input type="tel" id="reg-phone" name="phone" class="form-control" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="e.g. 0803 123 4567">
          </div>
          <div class="form-group">
            <label for="reg-email">Email Address <span class="required-mark">*</span></label>
            <input type="email" id="reg-email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
          </div>
          <div class="form-group">
            <label for="reg-nin">11-Digit NIN (National ID) <span class="required-mark">*</span></label>
            <input type="text" id="reg-nin" name="nin" class="form-control" maxlength="11" required value="<?= e($_POST['nin'] ?? '') ?>" placeholder="11 digits">
          </div>
          <div class="form-group">
            <label for="reg-state">State <span class="required-mark">*</span></label>
            <select id="reg-state" name="state" class="form-control" required>
              <?php foreach ($statesLgas as $st => $lgas): ?>
                <option value="<?= e($st) ?>" <?= ($_POST['state'] ?? 'Kano') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="reg-lga">Local Government Area (LGA) <span class="required-mark">*</span></label>
            <select id="reg-lga" name="lga" class="form-control" required></select>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:14px;">
          <label for="reg-address">Current Residential Address <span class="required-mark">*</span></label>
          <input type="text" id="reg-address" name="residential_address" class="form-control" required value="<?= e($_POST['residential_address'] ?? '') ?>" placeholder="House No., Street, Area">
        </div>

        <div class="panel-muted" style="margin-bottom:14px;padding:16px;">
          <h3 style="font-size:0.95rem;margin-bottom:10px;color:var(--green);">Guarantor 1 (Primary Surety)</h3>
          <div class="form-grid">
            <div class="form-group">
              <label for="g1-name">Full Name <span class="required-mark">*</span></label>
              <input type="text" id="g1-name" name="guarantor1_name" class="form-control" required value="<?= e($_POST['guarantor1_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="g1-phone">Phone Number <span class="required-mark">*</span></label>
              <input type="tel" id="g1-phone" name="guarantor1_phone" class="form-control" required value="<?= e($_POST['guarantor1_phone'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="g1-rel">Relationship <span class="required-mark">*</span></label>
              <input type="text" id="g1-rel" name="guarantor1_relationship" class="form-control" required value="<?= e($_POST['guarantor1_relationship'] ?? '') ?>" placeholder="e.g. Father, Uncle, Employer">
            </div>
            <div class="form-group">
              <label for="g1-addr">Residential / Workplace Address <span class="required-mark">*</span></label>
              <input type="text" id="g1-addr" name="guarantor1_address" class="form-control" required value="<?= e($_POST['guarantor1_address'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="panel-muted" style="margin-bottom:14px;padding:16px;">
          <h3 style="font-size:0.95rem;margin-bottom:10px;color:var(--green);">Guarantor 2 (Secondary Surety)</h3>
          <div class="form-grid">
            <div class="form-group">
              <label for="g2-name">Full Name <span class="required-mark">*</span></label>
              <input type="text" id="g2-name" name="guarantor2_name" class="form-control" required value="<?= e($_POST['guarantor2_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="g2-phone">Phone Number <span class="required-mark">*</span></label>
              <input type="tel" id="g2-phone" name="guarantor2_phone" class="form-control" required value="<?= e($_POST['guarantor2_phone'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="g2-rel">Relationship <span class="required-mark">*</span></label>
              <input type="text" id="g2-rel" name="guarantor2_relationship" class="form-control" required value="<?= e($_POST['guarantor2_relationship'] ?? '') ?>" placeholder="e.g. Brother, Colleague, Guardian">
            </div>
            <div class="form-group">
              <label for="g2-addr">Residential / Workplace Address <span class="required-mark">*</span></label>
              <input type="text" id="g2-addr" name="guarantor2_address" class="form-control" required value="<?= e($_POST['guarantor2_address'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:14px;">
          <label for="reg-photo">Passport / Profile Photograph (From Gallery or Camera — For Your Digital ID Card)</label>
          <input type="file" id="reg-photo" name="user_photo" class="form-control" accept="image/*">
        </div>

        <div class="form-group" style="margin-bottom:18px;">
          <label for="reg-pass">Create Account Password (min. 6 characters) <span class="required-mark">*</span></label>
          <div style="position:relative;display:flex;align-items:center;">
            <input type="password" id="reg-pass" name="password" class="form-control" minlength="6" required style="padding-right:44px;">
            <button type="button" class="pwd-eye-btn" data-toggle-pwd="reg-pass" aria-label="Show or hide password" style="position:absolute;right:8px;background:none;border:none;cursor:pointer;padding:6px;color:var(--muted);">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Register &amp; Generate My User ID</button>
      </form>

      <!-- LOGIN FORM -->
      <form method="post" action="/index.php" id="citizen-login-form" style="display:<?= $mode === 'login' ? 'block' : 'none' ?>;">
        <?= Csrf::field() ?>
        <input type="hidden" name="auth_mode" value="login">

        <div class="form-group" style="margin-bottom:14px;">
          <label for="log-id">Email Address or User ID (e.g. GDO-2026-000001) <span class="required-mark">*</span></label>
          <input type="text" id="log-id" name="identifier" class="form-control" required value="<?= e($_POST['identifier'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-bottom:12px;">
          <label for="log-pass">Password <span class="required-mark">*</span></label>
          <div style="position:relative;display:flex;align-items:center;">
            <input type="password" id="log-pass" name="password" class="form-control" required style="padding-right:44px;">
            <button type="button" class="pwd-eye-btn" data-toggle-pwd="log-pass" aria-label="Show or hide password" style="position:absolute;right:8px;background:none;border:none;cursor:pointer;padding:6px;color:var(--muted);">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <div style="text-align:right;margin-bottom:16px;">
          <a href="/forgot-password.php" class="text-small">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-navy btn-lg" style="width:100%;">Sign In to Property Dashboard</button>
      </form>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const statesLgas = <?= json_encode($statesLgas, JSON_UNESCAPED_UNICODE) ?>;
  const stateSel = document.getElementById('reg-state');
  const lgaSel = document.getElementById('reg-lga');
  const selectedLga = <?= json_encode((string)($_POST['lga'] ?? '')) ?>;

  function populateLgas() {
    const lgas = statesLgas[stateSel.value] || [];
    lgaSel.innerHTML = lgas.map((l) => `<option value="${l}" ${l === selectedLga ? 'selected' : ''}>${l}</option>`).join('');
  }
  stateSel.addEventListener('change', populateLgas);
  populateLgas();

  const regForm = document.getElementById('citizen-register-form');
  const logForm = document.getElementById('citizen-login-form');
  const regBtn = document.getElementById('tab-register-btn');
  const logBtn = document.getElementById('tab-login-btn');

  regBtn.addEventListener('click', () => {
    regForm.style.display = 'block';
    logForm.style.display = 'none';
    regBtn.className = 'btn btn-primary';
    logBtn.className = 'btn btn-outline';
  });
  logBtn.addEventListener('click', () => {
    regForm.style.display = 'none';
    logForm.style.display = 'block';
    logBtn.className = 'btn btn-primary';
    regBtn.className = 'btn btn-outline';
  });

  document.querySelectorAll('.pwd-eye-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.getAttribute('data-toggle-pwd'));
      if (!target) return;
      const isPwd = target.type === 'password';
      target.type = isPwd ? 'text' : 'password';
      btn.style.color = isPwd ? 'var(--green)' : 'var(--muted)';
    });
  });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
