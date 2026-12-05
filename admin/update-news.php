<?php
/**
 * Admin Update News Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:edit-news.php?id=" . (int)($_POST['id'] ?? 0) . "&failed=csrf");
    exit;
}

$id          = isset($_POST['id']) ? intval($_POST['id']) : 0;
$news_title  = trim($_POST['news_title'] ?? '');
$news_detail = trim($_POST['news_detail'] ?? '');
$delete_image = isset($_POST['delete_image']) && $_POST['delete_image'] === '1';

if ($id <= 0 || $news_title === '' || $news_detail === '') {
    header("location:edit-news.php?id=$id&failed=validation");
    exit;
}

// Current file path
$current = $db->prepare("SELECT file FROM news WHERE id = :id");
$current->execute([':id' => $id]);
$currentFile = $current->fetchColumn();

// Handle new file upload
$newFile = $currentFile;
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file_name   = strtolower($_FILES['file']['name']);
    $file_ext    = substr($file_name, strrpos($file_name, '.') + 1);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_ext)) {
        header("location:edit-news.php?id=$id&failed=filetype");
        exit;
    }
    if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
        header("location:edit-news.php?id=$id&failed=size");
        exit;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mime, $allowedMime)) {
        header("location:edit-news.php?id=$id&failed=mime");
        exit;
    }
    $prefix        = 'efac_' . bin2hex(random_bytes(8));
    $new_file_name = $prefix . '.' . $file_ext;
    $path          = '../uploads/' . $new_file_name;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
        header("location:edit-news.php?id=$id&failed=upload");
        exit;
    }
    // Delete old file (sanitize filename to prevent path traversal)
    $safeFile = basename($currentFile);
    if ($safeFile && file_exists("../uploads/$safeFile")) {
        unlink("../uploads/$safeFile");
    }
    $newFile = $new_file_name;
} elseif ($delete_image) {
    $safeFile = basename($currentFile);
    if ($safeFile && file_exists("../uploads/$safeFile")) {
        unlink("../uploads/$safeFile");
    }
    $newFile = '';
}

$q = $db->prepare(
    "UPDATE news SET news_title = :title, news_detail = :detail, file = :file WHERE id = :id"
);
$q->execute([
    ':title'  => $news_title,
    ':detail' => $news_detail,
    ':file'   => $newFile,
    ':id'     => $id,
]);

header("location:edit-news.php?id=$id&success=true");
exit;
