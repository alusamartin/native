<?php
/** Admin: delete a contact message. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-messages.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $db->prepare("DELETE FROM contact_messages WHERE id=:id")->execute([':id' => $id]);
    $_SESSION['as_flash'] = ['type' => 'success', 'message' => 'Message deleted.'];
}
header("location: manage-messages.php"); exit;
