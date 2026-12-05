<?php
/**
 * Save the SMS gateway and social links used by the outreach module.
 *
 * A blank API key keeps the saved one, so the office can change the project or
 * sender without pasting the secret again. The key is never shown back.
 */
include '../includes/connect.php';
require_once '../includes/church-functions.php';
require_once '../includes/messaging.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: messaging.php');
    exit;
}
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => 'Your session expired. Nothing was changed.'];
    header('Location: messaging.php');
    exit;
}

$return = strtolower(trim((string) ($_POST['return'] ?? 'sms')));
$returnTab = $return === 'social' ? 'social' : 'sms';
$current = messaging_settings();

$key = trim((string) ($_POST['sms_api_key'] ?? ''));
if (!empty($_POST['sms_api_key_clear'])) {
    $key = '';
} elseif ($key === '') {
    $key = trim((string) ($current['sms_api_key'] ?? ''));
}
$key = mb_substr($key, 0, 255, 'UTF-8');

$username = mb_substr(trim((string) ($_POST['sms_username'] ?? '')), 0, 100, 'UTF-8');
$sender = mb_substr(trim((string) ($_POST['sms_sender_id'] ?? '')), 0, 50, 'UTF-8');

$whatsapp = messaging_normalize_phone($_POST['whatsapp_number'] ?? '');
$facebook = mb_substr(trim((string) ($_POST['facebook'] ?? '')), 0, 255, 'UTF-8');
$twitter = mb_substr(trim((string) ($_POST['twitter'] ?? '')), 0, 100, 'UTF-8');
$instagram = mb_substr(trim((string) ($_POST['status'] ?? '')), 0, 100, 'UTF-8');

try {
    if ($returnTab === 'social') {
        $db->prepare("UPDATE settings SET
            whatsapp_number = :whatsapp,
            linkedin = :linkedin,
            facebook = :facebook,
            twitter = :twitter,
            status = :instagram
            WHERE id=1")
            ->execute([
                ':whatsapp'  => $whatsapp,
                ':linkedin'  => $whatsapp,
                ':facebook'  => $facebook,
                ':twitter'   => $twitter,
                ':instagram' => $instagram,
            ]);
    } else {
        $db->prepare("UPDATE settings SET
            sms_api_key = :key,
            sms_username = :username,
            sms_sender_id = :sender
            WHERE id=1")
            ->execute([
                ':key'      => $key,
                ':username' => $username,
                ':sender'   => $sender,
            ]);
    }
} catch (Exception $e) {
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => 'The settings could not be saved. Check the database and try again.'];
    header('Location: messaging.php?tab=' . $returnTab);
    exit;
}

$_SESSION['as_flash'] = [
    'type'    => 'success',
    'message' => $returnTab === 'social' ? 'Social links saved.' : 'SMS settings saved.',
];
header('Location: messaging.php?tab=' . $returnTab);
exit;
