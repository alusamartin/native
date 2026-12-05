<?php
$asPageTitle = 'Write a newsletter';
$asPageIntro = 'One message to everyone on the list. Each reader gets their own unsubscribe link in the message, so nobody can remove anyone else.';
include "header.php";
include_once __DIR__ . '/../includes/church-functions.php';
require_once __DIR__ . '/../includes/newsletter.php';

$active = 0;
$total = 0;
try {
    $active = (int) $db->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status='active'")->fetchColumn();
    $total = (int) $db->query("SELECT COUNT(*) FROM newsletter_subscribers")->fetchColumn();
} catch (Exception $e) {
    $active = 0;
    $total = 0;
}

// A send is two steps: the compose form holds the draft, then the review
// screen shows it again and only its Confirm button sends. The draft also
// prefills the compose form, so "Back to editing" does not lose the writing.
$draft = $_SESSION['newsletter_draft'] ?? null;
if (!is_array($draft) || trim((string) ($draft['subject'] ?? '')) === '' || trim((string) ($draft['body'] ?? '')) === '') {
    $draft = null;
}
$review = $draft !== null && isset($_GET['review']);
$draftSubject = $draft !== null ? (string) $draft['subject'] : '';
$draftBody = $draft !== null ? (string) $draft['body'] : '';

$history = [];
try {
    $history = $db->query("SELECT id, subject, recipients, sent_count, failed_count, sent_by, sent_by_email, sent_at
        FROM newsletter_sends ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $history = [];
}

$adminEmail = '';
$admin = admin_current($db);
if ($admin) {
    $adminEmail = trim((string) ($admin['email'] ?? ''));
}
if ($adminEmail === '') {
    $adminEmail = trim((string) ($_SESSION['SESS_EMAIL'] ?? ''));
}

$testStatus = (string) get('test');

$done = (string) get('done');
$sent = (int) get('n');
$failed = (int) get('f');

// Read the server's own rejection lines before the flash, so the flash can
// point at them instead of only counting failures. Campaign lines are per
// address; a test copy is a single reason and was not logged.
$errorDetails = trim((string) ($_SESSION['newsletter_errors'] ?? ''));
unset($_SESSION['newsletter_errors']);
$testErrorDetails = trim((string) ($_SESSION['newsletter_test_error'] ?? ''));
unset($_SESSION['newsletter_test_error']);
$errorIsTest = false;
if ($errorDetails === '' && $testStatus === 'failed' && $testErrorDetails !== '') {
    $errorDetails = $testErrorDetails;
    $errorIsTest = true;
}

$flashText = '';
$flashType = 'success';
switch ($done) {
    case 'sent':
        $flashText = 'Sent — ' . $sent . ' message' . ($sent === 1 ? '' : 's') . ' delivered.';
        break;
    case 'partial':
        $flashText = 'Partly sent — ' . $sent . ' delivered, ' . $failed . ' failed.'
            . ($errorDetails !== '' ? ' The mail server\'s reason for each failed address is shown below.' : ' Check the mail server and try again.');
        $flashType = 'error';
        break;
    case 'empty':
        $flashText = 'Add a subject and a message first.';
        $flashType = 'error';
        break;
    case 'toolong':
        $flashText = 'Keep the subject to 150 characters and the message to 5000.';
        $flashType = 'error';
        break;
    case 'csrf':
        $flashText = 'Your session expired before the message was sent. Please try again.';
        $flashType = 'error';
        break;
    case 'duplicate':
        $flashText = 'That send was already submitted, or the review form expired. Nothing was sent twice. Check the send history, then review the draft again if you still need to send it.';
        $flashType = 'error';
        break;
    case 'denied':
        $flashText = 'Your role cannot send the newsletter.';
        $flashType = 'error';
        break;
    case 'failed':
        $flashText = 'Nothing was delivered.'
            . ($errorDetails !== '' ? ' The mail server\'s reason for each address is shown below.' : ' Check the mail server, or whether anyone is still subscribed.');
        $flashType = 'error';
        break;
}

if ($testStatus === 'sent') {
    $flashText = 'Test copy sent to ' . $adminEmail . '. Its unsubscribe link is a real token for your own address only; the subscriber list was not touched.';
    $flashType = 'success';
} elseif ($testStatus === 'failed') {
    $flashText = 'The test copy could not be sent.'
        . ($errorDetails !== '' ? ' The mail server\'s reason is shown below.' : ' Check the mail server and try again.');
    $flashType = 'error';
} elseif ($testStatus === 'noemail') {
    $flashText = 'Your admin account has no email address, so there is nowhere to send a test copy.';
    $flashType = 'error';
}
?>
<div class="graphs">

  <?php if ($flashText !== ''): ?><div><?= App::message($flashType, $flashText) ?></div><?php endif; ?>

  <?php if ($errorDetails !== ''): ?>
  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="fa fa-exclamation-circle"></i> What the mail server said</h2>
      <span class="as-badge amber"><?= $errorIsTest ? 'test copy' : 'per address' ?></span>
    </div>
    <div class="as-card-body">
      <div style="white-space:pre-wrap;border:1px solid #f1c9c9;border-radius:10px;padding:14px;background:#fff8f8;color:#8a1c1c;max-height:300px;overflow:auto;"><?= e($errorDetails) ?></div>
      <?php if ($errorIsTest): ?>
      <p class="as-hint" style="margin:10px 0 0;">Nothing was sent and no send was logged. Fix the host, port or password, then send another test copy.</p>
      <p style="margin:10px 0 0;"><a href="settings.php" class="btn btn-default btn-sm">Open email settings</a></p>
      <?php else: ?>
      <p class="as-hint" style="margin:10px 0 0;">The same detail is saved with this send in the history. Bounces that arrive later, as a separate delivery report, cannot be shown here.</p>
      <p style="margin:10px 0 0;"><a href="newsletter-history.php" class="btn btn-default btn-sm">Open send history</a></p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-envelope"></i> <?= $review ? 'Review before sending' : 'One message, every subscriber' ?></h2>
      <span class="as-badge <?= $active > 0 ? 'green' : 'amber' ?>"><?= $active ?> active</span>
    </div>
    <div class="as-card-body">
      <p class="as-hint" style="margin:0 0 16px;">
        <?= (int) $total ?> <?= $total === 1 ? 'address is' : 'addresses are' ?> on the list.
        Each message ends with the reader's own unsubscribe link.
        <?php if ($active < $total): ?><?= (int) ($total - $active) ?> inactive <?= ($total - $active) === 1 ? 'address is' : 'addresses are' ?> skipped.<?php endif; ?>
      </p>

      <?php if ($active < 1): ?>
      <div class="as-empty"><i class="lnr lnr-users"></i>No active subscribers yet. The sign-up form in the site footer feeds this list.</div>
      <?php elseif ($review): ?>
      <p class="as-hint" style="margin:0 0 16px;">
        Nothing has been sent yet. This is the message <?= $active ?> subscriber<?= $active === 1 ? '' : 's' ?> will receive;
        each copy ends with that reader's own unsubscribe link.
      </p>
      <div class="form-group">
        <span class="form-label">Subject</span>
        <p style="font-weight:600;margin:0;"><?= e($draftSubject) ?></p>
      </div>
      <div class="form-group">
        <span class="form-label">Message</span>
        <div style="white-space:pre-wrap;border:1px solid #e3e6ef;border-radius:10px;padding:14px;background:#fafbff;max-height:360px;overflow:auto;"><?= e($draftBody) ?></div>
      </div>
      <p class="as-hint" style="margin:0 0 14px;">
        Sending cannot be undone. Go back to editing if anything needs to change.
      </p>
      <form method="post" action="send-newsletter.php">
        <?= csrf_field() ?>
        <?= send_once_field('newsletter:campaign') ?>
        <input type="hidden" name="confirm" value="1">
        <button type="submit" class="btn btn-danger">Send to <?= $active ?> subscriber<?= $active === 1 ? '' : 's' ?></button>
        <a href="newsletter.php?edit=1" class="btn btn-default">Back to editing</a>
      </form>
      <?php if ($adminEmail !== ''): ?>
      <form method="post" action="send-newsletter.php" style="margin-top:14px;">
        <?= csrf_field() ?>
        <input type="hidden" name="test" value="1">
        <button type="submit" class="btn btn-default">Send a test copy to <?= e($adminEmail) ?></button>
      </form>
      <p class="as-hint" style="margin:8px 0 0;">The test copy goes only to you. Its unsubscribe link is a genuine token that opens the normal confirmation but only removes that test token — your address is never added to the list, and no one else is mailed.</p>
      <?php endif; ?>
      <?php else: ?>
      <form method="post" action="send-newsletter.php">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="newsletter-subject">Subject <span class="required">*</span></label>
          <input type="text" id="newsletter-subject" name="subject" class="form-control" maxlength="150" required placeholder="e.g. This Sunday at Grace Fellowship" value="<?= e($draftSubject) ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="newsletter-body">Message <span class="required">*</span></label>
          <textarea id="newsletter-body" name="body" class="form-control" rows="12" maxlength="5000" required style="min-height:240px;" placeholder="Write the message they will read. Line breaks are kept."><?= e($draftBody) ?></textarea>
        </div>
        <p class="as-hint" style="margin:0 0 14px;">
          Plain text only. The subject and message above are sent as written, and every copy ends with
          “Unsubscribe: …” carrying that reader's own link. You will see the message and the recipient count once more before anything is sent.
        </p>
        <button type="submit" class="btn btn-primary">Review before sending</button>
        <a href="manage-subscribers.php" class="btn btn-default">View the list</a>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="as-card">
    <div class="as-card-head">
      <h2><i class="lnr lnr-clock"></i> Recent sends</h2>
      <span class="as-badge"><?= count($history) ?> shown</span>
      <a href="newsletter-history.php" class="btn btn-default btn-xs" style="margin-left:8px;">View all sends</a>
    </div>
    <div class="as-card-body">
      <?php if (!$history): ?>
      <div class="as-empty"><i class="lnr lnr-clock"></i>Nothing sent yet. The first confirmed send will appear here.</div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>When</th><th>Subject</th><th>Recipients</th><th>Delivered</th><th>Failed</th><th>Sent by</th></tr></thead>
          <tbody>
            <?php foreach ($history as $h): ?>
            <tr>
              <td><?= e(date('j M Y, H:i', strtotime((string) $h['sent_at']))) ?></td>
              <td><a href="newsletter-send.php?id=<?= (int) $h['id'] ?>" title="Read exactly what was sent"><?= e($h['subject']) ?></a></td>
              <td><?= (int) $h['recipients'] ?></td>
              <td><?= (int) $h['sent_count'] ?></td>
              <td<?= (int) $h['failed_count'] > 0 ? ' style="color:#b42318;font-weight:600;"' : '' ?>><?= (int) $h['failed_count'] ?></td>
              <td<?= $h['sent_by_email'] !== '' ? ' title="' . e($h['sent_by_email']) . '"' : '' ?>><?= e($h['sent_by']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>
<?= admin_query_profile_report() ?>
<?php include "footer.php"; ?>
