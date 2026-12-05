<?php
/** Admin: approve / hide a testimony. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-testimonies.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = ($_POST['status'] ?? 'approved') === 'pending' ? 'pending' : 'approved';
if ($id > 0) {
    $db->prepare("UPDATE testimonies SET status=:s WHERE id=:id")->execute([':s' => $status, ':id' => $id]);
}
header("location: manage-testimonies.php?success=true"); exit;
