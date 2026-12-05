<?php
/**
 * Admin: send one newsletter to every active subscriber.
 *
 * POST + CSRF only, because sending is a state change. Each message is built
 * with the recipient's own unsubscribe link (see includes/newsletter.php).
 *
 * Sending is two POSTs. The first validates the writing, parks it in the
 * session and returns to newsletter.php for a review screen; no mail leaves.
 * The second (the review screen's Confirm button) sends the parked draft, so a
 * single click on the compose screen can never reach the whole list.
 */
include '../includes/connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header('location: sign-in.php');
    exit;
}
include_once __DIR__ . '/../includes/church-functions.php';
require_once __DIR__ . '/../includes/newsletter.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('location: newsletter.php');
    exit;
}
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('location: newsletter.php?done=csrf');
    exit;
}
if (!admin_can('subscribers.manage', $db)) {
    header('location: newsletter.php?done=denied');
    exit;
}

// A test copy goes only to the signed-in admin, from the same draft, and
// changes nothing: no subscriber row, no send log, no draft clearing.
if ((string) ($_POST['test'] ?? '') === '1') {
    $draft = $_SESSION['newsletter_draft'] ?? null;
    if (!is_array($draft) || trim((string) ($draft['subject'] ?? '')) === '' || trim((string) ($draft['body'] ?? '')) === '') {
        header('location: newsletter.php?done=empty');
        exit;
    }
    $admin = admin_current($db);
    $to = trim((string) ($admin['email'] ?? ($_SESSION['SESS_EMAIL'] ?? '')));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        header('location: newsletter.php?review=1&test=noemail');
        exit;
    }
    $name = trim((string) ($admin['name'] ?? ($_SESSION['SESS_FIRST_NAME'] ?? '')));
    unset($_SESSION['newsletter_test_error']);
    $GLOBALS['newsletter_smtp_error'] = '';
    $ok = newsletter_send_test(trim((string) $draft['subject']), trim((string) $draft['body']), $to, $name, $db);
    if (!$ok) {
        // Keep the server's own reason for the screen, like a campaign send
        // keeps it per address. The screen shows it after this redirect.
        $why = trim((string) ($GLOBALS['newsletter_smtp_error'] ?? ''));
        $_SESSION['newsletter_test_error'] = $why !== ''
            ? $why
            : 'The test copy could not be prepared. Check the SMTP settings and the test address.';
    }
    header('location: newsletter.php?review=1&test=' . ($ok ? 'sent' : 'failed'));
    exit;
}

$confirmed = (string) ($_POST['confirm'] ?? '') === '1';

if ($confirmed) {
    $sendToken = (string) ($_POST['send_token'] ?? '');
    if (!send_once_valid('newsletter:campaign', $sendToken)) {
        header('location: newsletter.php?done=duplicate');
        exit;
    }
}

if (!$confirmed) {
    // Step one: check the writing, keep it for the review screen, send nothing.
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $body = trim((string) ($_POST['body'] ?? ''));
    if ($subject === '' || $body === '') {
        header('location: newsletter.php?done=empty');
        exit;
    }
    if (mb_strlen($subject) > 150 || mb_strlen($body) > 5000) {
        header('location: newsletter.php?done=toolong');
        exit;
    }
    $_SESSION['newsletter_draft'] = ['subject' => $subject, 'body' => $body, 'at' => time()];
    header('location: newsletter.php?review=1');
    exit;
}

// Step two: send only the draft that the review screen put in the session.
$draft = $_SESSION['newsletter_draft'] ?? null;
if (!is_array($draft)) {
    header('location: newsletter.php?done=empty');
    exit;
}
$subject = trim((string) ($draft['subject'] ?? ''));
$body = trim((string) ($draft['body'] ?? ''));
if ($subject === '' || $body === '') {
    header('location: newsletter.php?done=empty');
    exit;
}
if (mb_strlen($subject) > 150 || mb_strlen($body) > 5000) {
    header('location: newsletter.php?done=toolong');
    exit;
}

$result = newsletter_send_campaign($db, $subject, $body);
if ((int) $result['sent'] > 0) {
    // Delivered at least partly: this review form is now spent. A total
    // failure leaves it unspent, so an immediate retry is allowed.
    send_once_consume('newsletter:campaign', $sendToken);
}
// SMTP rejections are kept against each address, so a failure can be read
// afterwards instead of just a count. The same lines go into the send log and
// onto the next screen.
unset($_SESSION['newsletter_errors']);
$errorLines = [];
$errors = isset($result['errors']) && is_array($result['errors']) ? $result['errors'] : [];
foreach ($errors as $failedEmail => $why) {
    $errorLines[] = $failedEmail . ': ' . $why;
}
$errorText = implode("\n", $errorLines);
if ($errorText !== '') {
    $_SESSION['newsletter_errors'] = $errorText;
}
if ($result['sent'] > 0) {
    // Delivered (fully or partly): the draft is spent. A total failure keeps
    // it, so the writing is still in the compose box for another attempt.
    unset($_SESSION['newsletter_draft']);
}
// Log every attempt — partial or not — with its subject, the exact body that
// was sent, how many addresses it was for, and who confirmed it. Failing to
// log must not hide the send result.
$sender = admin_current($db);
$senderName = trim((string) ($sender['name'] ?? ($_SESSION['SESS_FIRST_NAME'] ?? '')));
$senderEmail = trim((string) ($sender['email'] ?? ($_SESSION['SESS_EMAIL'] ?? '')));
try {
    $db->prepare("INSERT INTO newsletter_sends
        (subject, body, error, recipients, sent_count, failed_count, sent_by, sent_by_email, sent_at)
        VALUES (:subject, :body, :error, :recipients, :sent, :failed, :by, :email, :at)")
        ->execute([
            ':subject' => $subject,
            ':body' => $body,
            ':error' => $errorText,
            ':recipients' => (int) $result['sent'] + (int) $result['failed'],
            ':sent' => (int) $result['sent'],
            ':failed' => (int) $result['failed'],
            ':by' => $senderName !== '' ? $senderName : 'Admin',
            ':email' => $senderEmail,
            ':at' => date('Y-m-d H:i:s'),
        ]);
} catch (Exception $e) {}

if ($result['failed'] > 0 && $result['sent'] > 0) {
    header('location: newsletter.php?' . http_build_query(['done' => 'partial', 'n' => $result['sent'], 'f' => $result['failed']]));
    exit;
}
if ($result['sent'] < 1) {
    header('location: newsletter.php?done=failed');
    exit;
}
header('location: newsletter.php?' . http_build_query(['done' => 'sent', 'n' => $result['sent']]));
exit;
