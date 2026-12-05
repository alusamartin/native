<?php
/**
 * Admin: resend the confirmation link for one pending signup.
 *
 * POST + CSRF only. Only a pending row is touched: a confirmed subscriber
 * must not be demoted or mailed another opt-in, and a missing row is left
 * alone. The shared helper stamps confirm_sent_at only after the transport
 * accepts the message. A successful send therefore starts a one-minute
 * cooldown; a failed send leaves the row untouched, so it can be retried at
 * once.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header('location: sign-in.php');
    exit;
}
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => 'Your session expired. Please try again.'];
    header('location: manage-subscribers.php');
    exit;
}

$row = null;
try {
    $stmt = $db->prepare("SELECT id, email, name, status, confirm_token, confirm_sent_at
        FROM newsletter_subscribers WHERE id=:id LIMIT 1");
    $stmt->execute([':id' => (int) ($_POST['id'] ?? 0)]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Exception $e) {
    $row = null;
}

if (!$row || strtolower((string) ($row['status'] ?? '')) !== 'pending') {
    $_SESSION['as_flash'] = [
        'type' => 'error',
        'message' => 'That signup is not waiting for confirmation, so no email was sent.',
    ];
    header('location: manage-subscribers.php');
    exit;
}

$email = trim((string) ($row['email'] ?? ''));
$lastSent = (int) strtotime((string) ($row['confirm_sent_at'] ?? ''));
if ($lastSent > time() - 60) {
    $_SESSION['as_flash'] = [
        'type' => 'error',
        'message' => 'A confirmation email to ' . $email . ' was sent less than a minute ago. Please wait a minute before trying again.',
    ];
    header('location: manage-subscribers.php');
    exit;
}

require_once __DIR__ . '/../includes/newsletter.php';
if (newsletter_send_pending_confirmation($db, $row)) {
    $_SESSION['as_flash'] = [
        'type' => 'success',
        'message' => 'A new confirmation email was sent to ' . $email . '.',
    ];
} else {
    $why = trim((string) ($GLOBALS['newsletter_smtp_error'] ?? ''));
    $_SESSION['as_flash'] = [
        'type' => 'error',
        'message' => 'The confirmation email to ' . $email . ' could not be sent.'
            . ($why !== '' ? ' ' . $why : ' Check the SMTP settings and try again.'),
    ];
}
header('location: manage-subscribers.php');
exit;
