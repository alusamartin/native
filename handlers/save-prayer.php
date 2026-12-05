<?php
/** Save prayer request — CSRF-protected, PDO only. */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ../prayer.php?error=1'); exit;
}
$name = trim($_POST['name'] ?? '');
$text = trim($_POST['request_text'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$cat = trim($_POST['category'] ?? 'general');
$privacy = trim($_POST['privacy'] ?? 'private');
$allowed = ['general','healing','family','finances','salvation','thanksgiving'];
if (!in_array($cat, $allowed)) $cat = 'general';
$isPrivate = ($privacy === 'share') ? 0 : 1;
$allowShare = ($privacy === 'share') ? 1 : 0;
if ($name === '' || $text === '') {
    header('Location: ../prayer.php?error=1'); exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
$q = $db->prepare("INSERT INTO prayer_requests (name,email,phone,category,request_text,is_private,allow_share,status) VALUES (:n,:e,:p,:c,:r,:ip,:as,'new')");
$q->execute([':n'=>$name,':e'=>$email,':p'=>$phone,':c'=>$cat,':r'=>$text,':ip'=>$isPrivate,':as'=>$allowShare]);
header('Location: ../prayer.php?prayer=1'); exit;
