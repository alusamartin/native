<?php
/**
 * Save About Us Content
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:add-about.php?failed=csrf");
    exit;
}

$body = trim($_POST['body'] ?? '');
if ($body === '') {
    header("location:add-about.php?failed=validation");
    exit;
}

$existing = $db->prepare("SELECT id FROM tbl_about WHERE id = 1");
$existing->execute();
if ($existing->fetch()) {
    $q = $db->prepare("UPDATE tbl_about SET body = :body WHERE id = 1");
} else {
    $q = $db->prepare("INSERT INTO tbl_about (id, body) VALUES (1, :body)");
}

$q->execute([':body' => $body]);
header("location:add-about.php?success=true");
exit;
