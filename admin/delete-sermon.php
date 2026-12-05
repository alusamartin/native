<?php
/** Admin: delete a sermon. POST + CSRF only. */
include '../includes/connect.php';
include '../includes/church-functions.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location: manage-sermons.php?failed=csrf"); exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    // Read the uploaded media first so its files can go with the row.
    try {
        $q = $db->prepare("SELECT video_file, audio_file, video_poster FROM sermons WHERE id=:id LIMIT 1");
        $q->execute([':id' => $id]);
        $row = $q->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) { $row = []; }
    $db->prepare("DELETE FROM sermons WHERE id=:id")->execute([':id' => $id]);
    church_media_delete($row['video_file'] ?? '');
    church_media_delete($row['audio_file'] ?? '');
    church_media_delete($row['video_poster'] ?? '');
}
header("location: manage-sermons.php?success=true"); exit;
