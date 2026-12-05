<?php
/** Admin: remove one number from the SMS opt-out list. POST + CSRF only. */
include '../includes/connect.php';
require_once '../includes/messaging.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: manage-sms-optouts.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => 'Your session expired. Please try again.'];
    header('Location: manage-sms-optouts.php');
    exit;
}

if (!admin_can('messaging.manage', $db)) {
    http_response_code(403);
    exit('Not allowed.');
}

$id = (int) ($_POST['id'] ?? 0);
if (messaging_sms_optout_remove($db, $id)) {
    $_SESSION['as_flash'] = ['type' => 'success', 'message' => 'That number can receive church SMS broadcasts again.'];
} else {
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => 'That opt-out was not found, or could not be removed.'];
}

header('Location: manage-sms-optouts.php');
exit;
