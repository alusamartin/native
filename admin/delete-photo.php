<?php
/**
 * Delete a gallery photo. CSRF-protected.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:all-photos.php?failed=csrf");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("location:all-photos.php?failed=invalid");
    exit;
}

// Get file path first
$stmt = $db->prepare("SELECT file FROM gallery WHERE id = :id");
$stmt->execute([':id' => $id]);
$file = $stmt->fetchColumn();

// Delete from database
$q = $db->prepare("DELETE FROM gallery WHERE id = :id");
$q->execute([':id' => $id]);

// Delete physical file (sanitize filename to prevent path traversal)
$safeFile = basename($file);
if ($safeFile && file_exists("../uploads/$safeFile")) {
    unlink("../uploads/$safeFile");
}

header("location:all-photos.php?success=true");
exit;
exit;
