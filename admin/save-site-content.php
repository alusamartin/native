<?php
/**
 * Save Website Content
 * Accepts only the keys registered in content.php.
 */
include '../includes/connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['as_flash'] = ['type' => 'error', 'message' => 'Your session expired. Please try saving again.'];
    header("location:site-content.php");
    exit;
}

include_once __DIR__ . '/../includes/content.php';
content_store();

$values = $_POST['fields'] ?? [];
if (!is_array($values)) {
    $values = [];
}

$changed = save_content_values($values);

$_SESSION['as_flash'] = [
    'type'    => 'success',
    'message' => $changed > 0
        ? $changed . ' section' . ($changed === 1 ? '' : 's') . ' updated. Your website now shows the new wording.'
        : 'No changes to save — everything already matches what is on the website.',
];

header("location:site-content.php");
exit;
