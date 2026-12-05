<?php
/**
 * Send one SMS broadcast. Email is deliberately not sent here.
 *
 * Email goes only through newsletter.php -> send-newsletter.php, so the review
 * screen, optional test copy and subscriber rights are never bypassed. Every SMS
 * attempt is logged, partial or not.
 */
include '../includes/connect.php';
require_once '../includes/church-functions.php';
require_once '../includes/messaging.php';

function messaging_flash($type, $message, $tab)
{
    $_SESSION['as_flash'] = ['type' => $type, 'message' => $message];
    header('Location: messaging.php?tab=' . $tab);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: messaging.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    messaging_flash('error', 'Your session expired before anything was sent. Please try again.', 'overview');
}

if (empty($_POST['confirm'])) {
    messaging_flash('error', 'Tick the confirmation box before sending.', 'overview');
}

$channel = strtolower(trim((string) ($_POST['channel'] ?? '')));
if ($channel !== 'sms') {
    if ($channel === 'email') {
        // A stale form or bookmark can still post here. The newsletter page
        // owns its own permission check and review step; never send email from
        // this endpoint.
        $_SESSION['as_flash'] = [
            'type' => 'error',
            'message' => 'Email is sent from the newsletter composer, where you can review it and send a test copy first. Nothing was sent from this page.',
        ];
        header('Location: newsletter.php');
        exit;
    }
    messaging_flash('error', 'Choose SMS before sending.', 'overview');
}

// The hidden send token belongs to this one form rendering. It is checked
// before any work and consumed only after at least one message is delivered,
// so a double-click cannot send twice but a total failure can be retried.
$sendToken = (string) ($_POST['send_token'] ?? '');
if (!send_once_valid('messaging:' . $channel, $sendToken)) {
    messaging_flash(
        'error',
        'That send was already submitted, or the form expired. Reload the page and check the message history before trying again.',
        $channel
    );
}

$audiences = messaging_audiences();
$audience = strtolower(trim((string) ($_POST['audience'] ?? '')));
if (!isset($audiences[$audience])) {
    messaging_flash('error', 'Choose who should receive the SMS.', 'sms');
}

$message = trim(str_replace(["\r\n", "\r"], "\n", (string) ($_POST['message'] ?? '')));
if ($message === '') {
    messaging_flash('error', 'Write the SMS message first.', 'sms');
}
if (mb_strlen($message) > 480) {
    messaging_flash('error', 'Keep the SMS to 480 characters — about three messages per phone.', 'sms');
}
if (!messaging_sms_configured()) {
    messaging_flash('error', 'Connect the SMS gateway first, then send.', 'sms');
}

$recipients = messaging_phone_recipients(messaging_contacts($db, $audience), $db);
if (!$recipients) {
    messaging_flash('error', 'Nobody in that group has a phone number yet.', 'sms');
}

$result = messaging_sms_send_bulk($recipients, $message);
if ((int) ($result['sent'] ?? 0) > 0) {
    send_once_consume('messaging:sms', $sendToken);
}
$errorLines = [];
foreach (($result['errors'] ?? []) as $phone => $why) {
    $errorLines[] = $phone . ': ' . $why;
}
$errorText = implode("\n", $errorLines);
if ($errorText !== '') {
    $_SESSION['messaging_errors'] = $errorText;
}

messaging_log_campaign(
    $db,
    $audience,
    $message,
    count($recipients),
    $result,
    $errorText
);

$label = $audiences[$audience]['label'];
if ($result['failed'] > 0 && $result['sent'] > 0) {
    messaging_flash(
        'error',
        'Partly sent to ' . $label . ' — ' . $result['sent'] . ' delivered, ' . $result['failed'] . ' failed. The gateway\'s reason is shown on the page.',
        'sms'
    );
}
if ($result['sent'] < 1) {
    messaging_flash(
        'error',
        'Nothing was sent to ' . $label . '. ' . ($errorText !== '' ? 'The gateway\'s reason is shown on the page.' : 'Check the gateway settings and try again.'),
        'sms'
    );
}
messaging_flash('success', 'SMS sent to ' . $result['sent'] . ' number' . ($result['sent'] === 1 ? '' : 's') . ' in ' . $label . '.', 'sms');
