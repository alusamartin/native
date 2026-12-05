<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>
<?php include_once __DIR__ . '/includes/newsletter.php'; ?>
<?php
$pageTitle = "Confirm subscription";
$pageEyebrow = "Newsletter";
$pageBg = "images/photos/banner-default.jpg";
include __DIR__ . '/includes/page-banner.php';

$done = false;
$msg = '';
// The confirmation token is separate from the unsubscribe token: this page
// only ever activates a pending signup, never removes one.
$token = trim((string) (get('t') !== '' ? get('t') : post('t')));
$tokenRow = null;
if ($token !== '') {
    try {
        $stmt = $db->prepare("SELECT id, email, name FROM newsletter_subscribers
            WHERE confirm_token=:t AND status='pending' LIMIT 1");
        $stmt->execute([':t' => $token]);
        $tokenRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        $tokenRow = null;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid security token. Please try again.';
    } elseif ($tokenRow !== null) {
        try {
            $db->prepare("UPDATE newsletter_subscribers
                SET status='active', confirmed_at=:now, confirm_token=NULL
                WHERE id=:id AND status='pending'")
                ->execute([':now' => date('Y-m-d H:i:s'), ':id' => (int) $tokenRow['id']]);
            $done = true;
        } catch (Exception $e) {
            $msg = 'We could not save your confirmation. Please try again later.';
        }
    }
}
?>
<main id="main-content">
  <section class="section">
    <div class="container">
      <div class="connect-form-card" style="max-width:560px; margin:0 auto;">
        <div class="text-center">
          <span class="section-eyebrow">Newsletter</span>
          <h2 class="connect-form-title">Confirm subscription</h2>
          <p class="connect-form-sub">
            <?php if ($done): ?>
              You are on the list.
            <?php elseif ($tokenRow !== null): ?>
              One click confirms that this address should receive the newsletter.
            <?php else: ?>
              This confirmation link is no longer valid.
            <?php endif; ?>
          </p>
        </div>

        <?php if ($done): ?>
        <div class="alert alert-success">
          <i class="fa fa-check-circle"></i>
          <div class="alert-content">
            <div class="alert-title">You're subscribed</div>
            Thank you — the next newsletter will reach this address.
          </div>
        </div>
        <div class="text-center mt-5">
          <a href="index.php" class="btn btn-primary">Back home</a>
        </div>
        <?php elseif ($tokenRow !== null): ?>
        <?php if ($msg !== ''): ?>
        <div class="alert alert-danger">
          <i class="fa fa-exclamation-circle"></i>
          <div class="alert-content"><?= e($msg) ?></div>
        </div>
        <?php endif; ?>
        <form method="post" action="newsletter-confirm.php">
          <?= csrf_field() ?>
          <input type="hidden" name="t" value="<?= e($token) ?>">
          <div class="form-group">
            <label class="form-label" for="confirm-email">Email address</label>
            <input id="confirm-email" type="email" class="form-control" value="<?= e($tokenRow['email']) ?>" disabled>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block">Confirm subscription</button>
        </form>
        <?php else: ?>
        <div class="alert alert-danger">
          <i class="fa fa-exclamation-circle"></i>
          <div class="alert-content">
            <div class="alert-title">That link has already been used or has expired</div>
            If you meant to subscribe, enter your address in the newsletter form at the bottom of any page and we will send a fresh link.
          </div>
        </div>
        <div class="text-center mt-5">
          <a href="index.php" class="btn btn-primary">Back home</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
