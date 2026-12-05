<?php
// RFC 8058 one-click unsubscribe: the mailbox provider POSTs here with the
// recipient's token and List-Unsubscribe=One-Click. The token authorizes the
// request, so no CSRF field is required. Handle it before any HTML is sent.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && trim((string) ($_POST['List-Unsubscribe'] ?? '')) === 'One-Click') {
    require_once __DIR__ . '/includes/connect.php';
    require_once __DIR__ . '/includes/newsletter.php';
    $token = trim((string) (get('t') !== '' ? get('t') : post('t')));
    $tokenRow = $token !== '' ? newsletter_find_subscriber($db, $token) : null;
    if ($tokenRow === null) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "This unsubscribe link is invalid.\n";
        exit;
    }
    try {
        if ((int) ($tokenRow['id'] ?? 0) > 0) {
            $db->prepare("DELETE FROM newsletter_subscribers WHERE token=:t")->execute([':t' => $token]);
        } else {
            $db->prepare("DELETE FROM newsletter_test_tokens WHERE token=:t")->execute([':t' => $token]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "The unsubscribe request could not be completed.\n";
        exit;
    }
    http_response_code(200);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "You have been unsubscribed.\n";
    exit;
}
include __DIR__ . '/includes/header.php';
?>
<?php include __DIR__ . '/includes/church-functions.php'; ?>
<?php require_once __DIR__ . '/includes/lookup-throttle.php'; ?>
<?php include_once __DIR__ . '/includes/newsletter.php'; ?>
<?php
$pageTitle = "Unsubscribe";
$pageEyebrow = "Email preferences";
$pageBg = "images/photos/banner-default.jpg";
include __DIR__ . '/includes/page-banner.php';

$done = false;      // a personal link was confirmed and the row removed
$linkSent = false;  // the fallback form accepted an address (answer is neutral)
$msg = '';
// A newsletter carries ?t=… with that reader's private token. The email form
// stays as a fallback for anyone who lost the link, but it only sends the link.
$token = trim((string) (get('t') !== '' ? get('t') : post('t')));
$tokenRow = $token !== '' ? newsletter_find_subscriber($db, $token) : null;

if ($token !== '' && $tokenRow === null) {
  $msg = 'That unsubscribe link is no longer valid. Enter your email below and we will send a fresh one.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $msg = 'Invalid security token. Please try again.';
  } elseif ($tokenRow !== null) {
    // The token is the proof: only this recipient's own link removes them.
    // A test copy's token has no subscriber row (id 0), so confirming it
    // removes just that token and never touches the list.
    try {
      if ((int) ($tokenRow['id'] ?? 0) > 0) {
        $db->prepare("DELETE FROM newsletter_subscribers WHERE token=:t")->execute([':t' => $token]);
      } else {
        $db->prepare("DELETE FROM newsletter_test_tokens WHERE token=:t")->execute([':t' => $token]);
      }
    } catch (Exception $e) {}
    $done = true;
  } else {
    $email = trim($_POST['email'] ?? '');
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
      // Email the personal link instead of deleting someone on a typed
      // address. The reply is the same whether or not the address exists; the
      // per-address cooldown inside the helper stops repeat mail to one inbox.
      // That cooldown does not stop a script asking for many different
      // addresses, so requests are also counted per connection: once the limit
      // is reached every new address is refused for a cooling-off period.
      $throttleKey = lookup_throttle_key('unsubscribe');
      $wait = lookup_throttle_wait($db, $throttleKey);
      if ($wait > 0) {
        $minutes = max(1, (int) ceil($wait / 60));
        $msg = 'Too many unsubscribe requests from this connection. Please try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
      } else {
        lookup_throttle_hit($db, $throttleKey);
        newsletter_request_unsubscribe_link($db, $email);
        $linkSent = true;
      }
    } else {
      $msg = 'Please enter a valid email address.';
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
          <h2 class="connect-form-title">Unsubscribe</h2>
          <p class="connect-form-sub">
            <?php if ($tokenRow !== null && !$done): ?>
              This link is personal to your address, so no one else can use it.
            <?php elseif ($linkSent): ?>
              We only send a link when the address is on our list.
            <?php else: ?>
              Enter your email and we'll send you a personal unsubscribe link.
            <?php endif; ?>
          </p>
        </div>

        <?php if ($done): ?>
        <div class="alert alert-success">
          <i class="fa fa-check-circle"></i>
          <div class="alert-content">
            <div class="alert-title">You're unsubscribed</div>
            We're sorry to see you go — you're always welcome back.
          </div>
        </div>
        <div class="text-center mt-5">
          <a href="index.php" class="btn btn-primary">Back home</a>
        </div>
        <?php elseif ($linkSent): ?>
        <div class="alert alert-success">
          <i class="fa fa-envelope-open"></i>
          <div class="alert-content">
            <div class="alert-title">Check your inbox</div>
            If that address is on our list, a personal unsubscribe link is on its way. The link works only for that address.
          </div>
        </div>
        <div class="text-center mt-5">
          <a href="index.php" class="btn btn-primary">Back home</a>
        </div>
        <?php else: ?>
        <?php if ($msg !== ''): ?>
        <div class="alert alert-danger">
          <i class="fa fa-exclamation-circle"></i>
          <div class="alert-content"><?= e($msg) ?></div>
        </div>
        <?php endif; ?>
        <?php if ($tokenRow !== null): ?>
        <form method="post" action="unsubscribe.php">
          <?= csrf_field() ?>
          <input type="hidden" name="t" value="<?= e($token) ?>">
          <div class="form-group">
            <label class="form-label" for="unsub-email">Email address</label>
            <input id="unsub-email" type="email" class="form-control" value="<?= e($tokenRow['email']) ?>" disabled>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block">Unsubscribe me</button>
        </form>
        <?php else: ?>
        <form method="post" action="unsubscribe.php">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label" for="unsub-email">Email address <span class="required">*</span></label>
            <input id="unsub-email" type="email" name="email" class="form-control" placeholder="Your email" required>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block">Email me the unsubscribe link</button>
        </form>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
