<?php
/** Admin: delete a connect request. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-connect.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $db->prepare("DELETE FROM connect_requests WHERE id=:id")->execute([':id' => $id]);
}
header("location: manage-connect.php?success=true"); exit;
