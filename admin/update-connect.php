<?php
/** Admin: mark a connect request as contacted / new. POST + CSRF only. */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-connect.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = ($_POST['status'] ?? 'contacted') === 'new' ? 'new' : 'contacted';
if ($id > 0) {
    $db->prepare("UPDATE connect_requests SET status=:s WHERE id=:id")->execute([':s' => $status, ':id' => $id]);
}
header("location: manage-connect.php?success=true"); exit;
