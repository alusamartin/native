<?php
/** Admin: mark a prayer request as prayed / new. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-prayers.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = ($_POST['status'] ?? 'prayed') === 'new' ? 'new' : 'prayed';
if ($id > 0) {
    $db->prepare("UPDATE prayer_requests SET status=:s WHERE id=:id")->execute([':s' => $status, ':id' => $id]);
}
header("location: manage-prayers.php?success=true"); exit;
