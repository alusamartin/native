<?php
/** Save testimony — CSRF-protected, PDO only. Moderated (pending). */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ../prayer.php?error=1'); exit;
}
$name = trim($_POST['name'] ?? '');
$title = trim($_POST['title'] ?? '');
$body = trim($_POST['body'] ?? '');
if ($name === '' || $body === '') {
    header('Location: ../prayer.php?error=1'); exit;
}
$q = $db->prepare("INSERT INTO testimonies (name,title,body,status) VALUES (:n,:t,:b,'pending')");
$q->execute([':n'=>$name,':t'=>mb_substr($title,0,200),':b'=>$body]);
header('Location: ../prayer.php?testimony=1'); exit;
