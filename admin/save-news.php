<?php
/**
 * Admin Save News Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:compose-news.php?failed=csrf");
    exit;
}

$news_title = trim($_POST['news_title'] ?? '');
$news_detail = trim($_POST['news_detail'] ?? '');

if ($news_title === '' || $news_detail === '') {
    header("location:compose-news.php?failed=validation");
    exit;
}

// Handle file upload
$newsFile = '';
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file_name   = strtolower($_FILES['file']['name']);
    $file_ext    = substr($file_name, strrpos($file_name, '.') + 1);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_ext)) {
        header("location:compose-news.php?failed=filetype");
        exit;
    }
    if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
        header("location:compose-news.php?failed=size");
        exit;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mime, $allowedMime)) {
        header("location:compose-news.php?failed=mime");
        exit;
    }
    $prefix        = 'efac_' . bin2hex(random_bytes(8));
    $file_name_new = $prefix . '.' . $file_ext;
    $path          = '../uploads/' . $file_name_new;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
        header("location:compose-news.php?failed=upload");
        exit;
    }
    $newsFile = $file_name_new;
}

$q = $db->prepare(
    "INSERT INTO news (news_title, news_detail, file, date) VALUES (:title, :detail, :file, CURDATE())"
);
$q->execute([
    ':title'  => $news_title,
    ':detail' => $news_detail,
    ':file'   => $newsFile,
]);

header("location:compose-news.php?success=true");
exit;
