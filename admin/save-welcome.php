<?php
/**
 * Save Welcome Note
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:add-welcome.php?failed=csrf");
    exit;
}

$body = trim($_POST['body'] ?? '');
if ($body === '') {
    header("location:add-welcome.php?failed=validation");
    exit;
}

// Check if a welcome record exists
$existing = $db->prepare("SELECT id FROM welcome WHERE id = 1");
$existing->execute();
if ($existing->fetch()) {
    $q = $db->prepare("UPDATE welcome SET body = :body WHERE id = 1");
} else {
    $q = $db->prepare("INSERT INTO welcome (id, body) VALUES (1, :body)");
}

$q->execute([':body' => $body]);

header("location:add-welcome.php?success=true");
exit;
