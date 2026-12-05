<?php
/** Admin: delete a ministry. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-ministries.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $db->prepare("DELETE FROM ministries WHERE id=:id")->execute([':id' => $id]);
}
header("location: manage-ministries.php?success=true"); exit;
