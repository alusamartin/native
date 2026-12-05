<?php
/** Admin: mark a contact message as read / new. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-messages.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = ($_POST['status'] ?? 'read') === 'new' ? 'new' : 'read';
if ($id > 0) {
    $db->prepare("UPDATE contact_messages SET status=:s WHERE id=:id")->execute([':s' => $status, ':id' => $id]);
    $_SESSION['as_flash'] = [
        'type'    => 'success',
        'message' => $status === 'new' ? 'Message marked as new.' : 'Message marked as read.',
    ];
}
header("location: manage-messages.php"); exit;
