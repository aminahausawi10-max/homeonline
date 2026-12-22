<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Helpers.php';

$user = Auth::requireUser();
$pdo = Database::pdo();
$uid = (int)$user['id'];

$searches = $pdo->prepare('SELECT * FROM user_searches WHERE user_id = ? ORDER BY created_at DESC LIMIT 15');
$searches->execute([$uid]);
$searchRows = $searches->fetchAll();

$txns = $pdo->prepare(
    'SELECT t.*, p.registry_code, p.title AS property_title, p.neighborhood, p.state
     FROM user_transactions t
     JOIN properties p ON p.id = t.property_id
     WHERE t.user_id = ?
     ORDER BY t.created_at DESC'
);
$txns->execute([$uid]);
$txnRows = $txns->fetchAll();

$hasVerifiedPayment = false;
foreach ($txnRows as $tr) {
    if (($tr['payment_status'] ?? '') === 'verified') {
        $hasVerifiedPayment = true;
        break;
    }
}

$pageTitle = 'My Account & Records — GidaOnline';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm">
  <div class="container">
    <div class="panel" style="margin-bottom:24px;">
      <span class="eyebrow">Registered Citizen Profile</span>
      <h1 style="margin-bottom:8px;"><?= e($user['full_name']) ?></h1>
      <div class="grid-4" style="margin-top:14px;">
        <div class="panel-muted" style="padding:12px;">
          <div class="text-small text-muted">Unique User ID</div>
          <strong style="color:var(--green);"><?= e($user['user_code']) ?></strong>
        </div>
        <div class="panel-muted" style="padding:12px;">
          <div class="text-small text-muted">Phone &amp; Email</div>
          <strong><?= e($user['phone']) ?></strong><br>
          <span class="text-small text-muted"><?= e($user['email']) ?></span>
        </div>
        <div class="panel-muted" style="padding:12px;">
          <div class="text-small text-muted">State &amp; LGA</div>
          <strong><?= e($user['lga']) ?>, <?= e($user['state']) ?></strong>
        </div>
        <div class="panel-muted" style="padding:12px;">
          <div class="text-small text-muted">NIN</div>
          <strong><?= e(substr($user['nin'], 0, 3) . '*****' . substr($user['nin'], -3)) ?></strong>
        </div>
      </div>
    </div>

    <?php if ($hasVerifiedPayment): ?>
      <div class="panel" style="margin-bottom:24px;border-left:4px solid var(--green);background:var(--green-soft);">
        <span class="eyebrow">Verified Payment Support</span>
        <h2 style="margin-bottom:6px;">Customer Support: +234 704 700 0070</h2>
        <p style="margin-bottom:14px;">
          Thank you for completing your payment. For further information, assistance or property-related enquiries, please contact our customer support team.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
          <a href="https://wa.me/2347047000070" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Chat on WhatsApp</a>
          <a href="tel:+2347047000070" class="btn btn-navy btn-sm">Call Customer Support</a>
        </div>
      </div>
    <?php endif; ?>

    <div class="panel" style="margin-bottom:24px;">
      <h2>Property Payment &amp; Tax Records</h2>
      <?php if (empty($txnRows)): ?>
        <p class="text-muted">You have not initiated any property payments yet. <a href="/dashboard.php">Search verified properties</a> to get started.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Property</th>
                <th>Base Price</th>
                <th>Gov. Taxes</th>
                <th>Total Payable</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($txnRows as $t): ?>
                <?php $b = status_badge_meta($t['payment_status']); ?>
                <tr>
                  <td><strong><?= e($t['transaction_ref']) ?></strong></td>
                  <td><a href="/property.php?id=<?= (int)$t['property_id'] ?>"><?= e($t['registry_code']) ?> — <?= e($t['property_title']) ?></a></td>
                  <td><?= format_naira($t['base_price']) ?></td>
                  <td><?= format_naira($t['total_taxes']) ?></td>
                  <td><strong><?= format_naira($t['total_payable']) ?></strong></td>
                  <td><span class="badge <?= e($b['class']) ?>"><?= e($b['label']) ?></span></td>
                  <td class="text-small text-muted"><?= e($t['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Recent Property Searches</h2>
      <?php if (empty($searchRows)): ?>
        <p class="text-muted">No saved search queries yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Search Filters</th><th>Matches</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($searchRows as $s): ?>
                <?php $f = json_decode((string)$s['filters_json'], true) ?: []; ?>
                <tr>
                  <td class="text-small">
                    <?php foreach ($f as $k => $v): ?>
                      <span class="badge badge-neutral"><?= e($k) ?>: <?= e((string)$v) ?></span>
                    <?php endforeach; ?>
                  </td>
                  <td><?= (int)$s['results_count'] ?></td>
                  <td class="text-small text-muted"><?= e($s['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
