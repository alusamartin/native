<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>
<?php require_once __DIR__ . '/includes/lookup-throttle.php'; ?>
<?php
$pageTitle = "My Giving";
$pageEyebrow = "Track your generosity";
$pageBg = "images/photos/banner-giving.jpg";
$breadcrumbItems = array(array('label' => 'Give', 'url' => 'donate.php'), array('label' => 'My Giving'));
include __DIR__ . '/includes/page-banner.php';

/**
 * Compare phone numbers by their last nine digits so that formats such as
 * "0712 345 678", "+254712345678" and "254712345678" match the same record.
 */
function giving_phone_digits($phone)
{
  $digits = preg_replace('/\D+/', '', (string) $phone);
  return $digits === '' ? '' : substr($digits, -9);
}

$lookup = [];
$searched = false;
$inputProblem = '';
$throttleMessage = '';

if (isset($_GET['phone']) || isset($_GET['receipt'])) {
  $searched = true;
  $phone = trim($_GET['phone'] ?? '');
  $receipt = trim($_GET['receipt'] ?? '');

  if ($receipt === '' || $phone === '') {
    $inputProblem = 'Both the receipt reference and the phone number are needed to show a record.';
  } else {
    $throttleKey = lookup_throttle_key('giving');
    $wait = lookup_throttle_wait($db, $throttleKey);

    if ($wait > 0) {
      $minutes = max(1, (int) ceil($wait / 60));
      $throttleMessage = 'Too many lookups from this connection. Please try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
    } else {
      lookup_throttle_hit($db, $throttleKey);
      try {
        // The receipt must match exactly, and the phone must be the same one
        // that was given with it; a partial or different number shows nothing.
        $q = $db->prepare("SELECT * FROM pledges WHERE receipt_ref = :r LIMIT 5");
        $q->execute([':r' => $receipt]);
        $wantedPhone = giving_phone_digits($phone);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
          if ($wantedPhone !== '' && giving_phone_digits($row['phone'] ?? '') === $wantedPhone) {
            $lookup[] = $row;
          }
        }
      } catch (Exception $e) {
        $lookup = [];
      }
    }
  }
}

$statusLabel = function ($s) {
  $map = ['pledged' => 'Pledged — not yet received', 'confirmed' => 'Confirmed — partially/fully received', 'fulfilled' => 'Received — thank you!', 'cancelled' => 'Cancelled'];
  return $map[$s] ?? ucfirst($s);
};
$statusClass = function ($s) {
  $map = ['pledged' => 'status-pledged', 'confirmed' => 'status-confirmed', 'fulfilled' => 'status-fulfilled', 'cancelled' => 'status-cancelled'];
  return $map[$s] ?? 'status-pledged';
};
?>
<main id="main-content">
  <section class="section">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow">Receipt lookup</span>
        <h2 class="section-title">My Giving</h2>
        <div class="section-divider"></div>
        <p class="section-subtitle">Find your giving records with your receipt reference or the phone number you gave with.</p>
      </div>

      <div class="giving-layout">
        <div class="giving-card animate-fade-in-up">
          <span class="section-eyebrow">Find your giving</span>
          <h3 class="giving-card-title">Look up a record</h3>
          <p class="giving-card-sub">Enter the receipt reference from your confirmation message <strong>and</strong> the phone number you gave with. Both must match.</p>
          <form method="get" action="my-giving.php">
            <div class="form-group">
              <label class="form-label" for="giving-receipt">Receipt reference</label>
              <input id="giving-receipt" type="text" name="receipt" class="form-control" placeholder="e.g. GFC-202609-A1B2C3" value="<?= e($_GET['receipt'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="giving-phone">Phone number used</label>
              <input id="giving-phone" type="tel" name="phone" class="form-control" placeholder="e.g. 0712 345 678" value="<?= e($_GET['phone'] ?? '') ?>" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Look up <i class="fa fa-search"></i></button>
          </form>
        </div>

        <div class="giving-card animate-fade-in-up delay-1">
          <span class="section-eyebrow">Results</span>
          <h3 class="giving-card-title">Your records</h3>
          <p class="giving-card-sub">Your giving records will appear here after you search.</p>

          <?php if (!$searched): ?>
          <div class="text-center py-8">
            <i class="fa fa-receipt" style="font-size:3rem; color:var(--gfc-300);"></i>
            <h4 class="mt-3">No search yet</h4>
            <p class="text-muted mb-0">Use the form to find your giving records.</p>
          </div>
          <?php elseif ($throttleMessage !== ''): ?>
          <div class="alert alert-warning">
            <i class="fa fa-clock"></i>
            <div class="alert-content">
              <div class="alert-title">Please wait a moment</div>
              <?= e($throttleMessage) ?>
            </div>
          </div>
          <?php elseif ($inputProblem !== ''): ?>
          <div class="alert alert-warning">
            <i class="fa fa-exclamation-circle"></i>
            <div class="alert-content">
              <div class="alert-title">Two details needed</div>
              <?= e($inputProblem) ?>
            </div>
          </div>
          <?php elseif (!$lookup): ?>
          <div class="alert alert-warning">
            <i class="fa fa-search"></i>
            <div class="alert-content">
              <div class="alert-title">No records found</div>
              Check the reference or phone number and try again — or <a href="contact.php">contact us</a>.
            </div>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="giving-table">
              <thead>
                <tr><th>Receipt</th><th>Amount</th><th>Category</th><th>Status</th><th>Date</th></tr>
              </thead>
              <tbody>
                <?php foreach ($lookup as $r): ?>
                <tr>
                  <td>
                    <span class="receipt d-block"><strong><?= e($r['receipt_ref'] ?: '-') ?></strong></span>
                    <?php if (!empty($r['is_recurring'])): ?>
                    <span class="status-pill recurring-pill">Recurring<?= $r['recurrence'] ? ' · ' . e($r['recurrence']) : '' ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="amount">KES <?= number_format($r['amount']) ?></td>
                  <td><?= e($r['category'] ?? '') ?></td>
                  <td><span class="status-pill <?= e($statusClass($r['status'])) ?>"><?= e($statusLabel($r['status'])) ?></span></td>
                  <td><?= e($r['date']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="connect-form-note mt-4 mb-0">"Pledged" means we haven't received it yet — fulfil via M-Pesa or bank on the <a href="donate.php">Give page</a> and quote your receipt reference.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
