<?php
/**
 * Save Church Programmes
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:add-program.php?failed=csrf");
    exit;
}

$name     = trim($_POST['name'] ?? '');
$body     = trim($_POST['body'] ?? '');
$schedule = trim($_POST['schedule'] ?? '');

if ($name === '') {
    header("location:add-program.php?failed=validation");
    exit;
}

$table = 'tbl_resources';
$existing = $db->prepare("SELECT id FROM $table WHERE id = 1");
$existing->execute();
if ($existing->fetch()) {
    $q = $db->prepare("UPDATE $table SET body = :body WHERE id = 1");
} else {
    $q = $db->prepare("INSERT INTO $table (id, body) VALUES (1, :body)");
}

$q->execute([':body' => "<h1>" . htmlspecialchars($name) . "</h1>\n<p>" . $body . "</p>\n<p><strong>Schedule:</strong> " . htmlspecialchars($schedule) . "</p>"]);

header("location:add-program.php?success=true");
exit;
