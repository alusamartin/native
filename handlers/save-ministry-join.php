<?php
/** Save ministry join interest — CSRF-protected, PDO only. */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ../ministries.php?error=1'); exit;
}
$mid = (int)($_POST['ministry_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$msg = trim($_POST['message'] ?? '');
if ($mid <= 0 || $name === '' || $phone === '') {
    header('Location: ../ministry-detail.php?id=' . $mid . '&error=1'); exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
$q = $db->prepare("INSERT INTO ministry_joins (ministry_id,name,email,phone,message,join_date) VALUES (:m,:n,:e,:p,:g,CURDATE())");
$q->execute([':m'=>$mid,':n'=>$name,':e'=>$email,':p'=>$phone,':g'=>$msg]);
header('Location: ../ministry-detail.php?id=' . $mid . '&joined=1'); exit;
