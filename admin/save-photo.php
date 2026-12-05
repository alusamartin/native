<?php
/**
 * Admin Save Photo Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:add-photo.php?failed=csrf");
    exit;
}

$caption = trim($_POST['caption'] ?? '');

if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    header("location:add-photo.php?failed=upload");
    exit;
}

$file_name = strtolower($_FILES['file']['name']);
$file_ext  = substr($file_name, strrpos($file_name, '.') + 1);
$allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
if (!in_array($file_ext, $allowed_ext)) {
    header("location:add-photo.php?failed=filetype");
    exit;
}
if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
    header("location:add-photo.php?failed=size");
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $_FILES['file']['tmp_name']);
finfo_close($finfo);
$allowedMime = ['image/jpeg', 'image/png', 'image/gif'];
if (!in_array($mime, $allowedMime)) {
    header("location:add-photo.php?failed=mime");
    exit;
}

$prefix         = 'efac_' . bin2hex(random_bytes(8));
$file_name_new  = $prefix . '.' . $file_ext;
$path           = '../uploads/' . $file_name_new;

if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
    header("location:add-photo.php?failed=upload");
    exit;
}

$q = $db->prepare("INSERT INTO gallery (caption, file) VALUES (:caption, :file)");
$q->execute([
    ':caption' => $caption,
    ':file'    => $file_name_new,
]);

header("location:add-photo.php?success=true");
exit;
