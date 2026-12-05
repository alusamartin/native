<?php include __DIR__ . '/includes/header.php'; ?>
<?php require_once __DIR__ . '/includes/church-functions.php'; ?>
<?php require_once __DIR__ . '/includes/messaging.php'; ?>
<?php
$done = false;
$phoneInput = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } else {
        $phoneInput = trim((string) ($_POST['phone'] ?? ''));
        $phone = messaging_normalize_phone($phoneInput);
        if ($phone === '') {
            $error = 'Enter a valid phone number, for example 0712 345 678.';
        } elseif (messaging_sms_optout_add($db, $phone)) {
            $done = true;
        } else {
            $error = 'The opt-out could not be saved. Please try again or contact the church office.';
        }
    }
}

$pageTitle = 'SMS opt-out';
$pageEyebrow = 'SMS preferences';
$pageBg = 'images/photos/banner-default.jpg';
include __DIR__ . '/includes/page-banner.php';
?>
<main id="main-content">
  <section class="section">
    <div class="container">
      <div class="connect-form-card" style="max-width:560px; margin:0 auto;">
        <div class="text-center">
          <span class="section-eyebrow">SMS broadcasts</span>
          <h2 class="connect-form-title">Stop SMS messages</h2>
          <p class="connect-form-sub">
            <?php if ($done): ?>
              Your number has been added to the church's SMS opt-out list.
            <?php else: ?>
              Enter the phone number that receives church SMS messages. We will stop sending bulk SMS broadcasts to it.
            <?php endif; ?>
          </p>
        </div>

        <?php if ($done): ?>
        <div class="alert alert-success">
          <i class="fa fa-check-circle"></i>
          <div class="alert-content">
            <div class="alert-title">You're opted out</div>
            We will not send church SMS broadcasts to that number. Email newsletters are separate and can be managed on the <a href="unsubscribe.php">unsubscribe page</a>.
          </div>
        </div>
        <div class="text-center mt-5">
          <a href="index.php" class="btn btn-primary">Back home</a>
        </div>
        <?php else: ?>
        <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
          <i class="fa fa-exclamation-circle"></i>
          <div class="alert-content"><?= e($error) ?></div>
        </div>
        <?php endif; ?>
        <form method="post" action="sms-opt-out.php">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label" for="sms-optout-phone">Phone number <span class="required">*</span></label>
            <input id="sms-optout-phone" type="tel" name="phone" class="form-control" maxlength="40" placeholder="e.g. 0712 345 678" autocomplete="tel" value="<?= e($phoneInput) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block">Stop SMS broadcasts</button>
        </form>
        <p class="text-muted text-center mt-5" style="font-size:0.9375rem;">
          This only stops bulk SMS broadcasts. If you typed the wrong number, contact the church office to have it removed from the list.
        </p>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
