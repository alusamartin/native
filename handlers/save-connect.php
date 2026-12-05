<?php
/** Save connect/next-steps request — CSRF-protected, PDO only. */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ../get-connected.php?error=1'); exit;
}
$type = trim($_POST['type'] ?? 'membership');
$allowed = ['membership', 'volunteer', 'baptism', 'counselling'];
if (!in_array($type, $allowed)) $type = 'membership';
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$details = trim($_POST['details'] ?? '');
if ($name === '' || $phone === '') {
    header('Location: ../get-connected.php?type=' . urlencode($type) . '&error=1'); exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
$q = $db->prepare("INSERT INTO connect_requests (type,name,email,phone,details,status) VALUES (:t,:n,:e,:p,:d,'new')");
$q->execute([':t'=>$type,':n'=>$name,':e'=>$email,':p'=>$phone,':d'=>$details]);
header('Location: ../get-connected.php?type=' . urlencode($type) . '&sent=1'); exit;
