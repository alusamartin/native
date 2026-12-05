<?php
/**
 * Delete a pledge record. CSRF-protected.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:manage-pledges.php?failed=csrf");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("location:manage-pledges.php?failed=invalid");
    exit;
}

$q = $db->prepare("DELETE FROM pledges WHERE id = :id");
$q->execute([':id' => $id]);

header("location:manage-pledges.php?success=true");
exit;
