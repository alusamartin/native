<?php
/**
 * Deletes a news item. CSRF-protected. Cleans up uploaded files.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:all-news.php?failed=csrf");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("location:all-news.php?failed=invalid");
    exit;
}

// Get file before deleting
$stmt = $db->prepare("SELECT file FROM news WHERE id = :id");
$stmt->execute([':id' => $id]);
$file = $stmt->fetchColumn();

$q = $db->prepare("DELETE FROM news WHERE id = :id");
$q->execute([':id' => $id]);

// Clean up uploaded file
$safeFile = basename($file);
if ($safeFile && file_exists("../uploads/$safeFile")) {
    unlink("../uploads/$safeFile");
}

header("location:all-news.php?success=true");
exit;
