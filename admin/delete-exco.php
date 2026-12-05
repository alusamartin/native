<?php
/**
 * Delete an exco (leadership member). CSRF-protected.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:all-excos.php?failed=csrf");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("location:all-excos.php?failed=invalid");
    exit;
}

$q = $db->prepare("DELETE FROM excos WHERE id = :id");
$q->execute([':id' => $id]);

header("location:all-excos.php?success=true");
exit;
