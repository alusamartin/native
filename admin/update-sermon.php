<?php
/** Admin: update sermon. */
include '../includes/connect.php';
include '../includes/church-functions.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }
// A POST larger than post_max_size arrives empty, not as an upload error.
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    header('location:manage-sermons.php?failed=size');
    exit;
}
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) { header("location:manage-sermons.php?failed=csrf"); exit; }
$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$series = trim($_POST['series'] ?? '');
$speaker = trim($_POST['speaker'] ?? '');
$date = trim($_POST['date'] ?? '');
$scripture = trim($_POST['scripture'] ?? '');
$desc = trim($_POST['description'] ?? '');
$audio = trim($_POST['audio_url'] ?? '');
$video = trim($_POST['video_url'] ?? '');
$yt = church_youtube_id(trim($_POST['youtube'] ?? ''));
$duration = trim($_POST['duration'] ?? '');
$status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
if ($id <= 0 || $title === '') { header("location:manage-sermons.php?failed=validation"); exit; }
if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = '';

// Keep the uploaded media unless it is replaced or explicitly removed.
try { $c = $db->prepare("SELECT video_file, audio_file, video_poster FROM sermons WHERE id=:id LIMIT 1"); $c->execute([':id' => $id]); $cur = $c->fetch(PDO::FETCH_ASSOC) ?: []; }
catch (Exception $e) { $cur = []; }
$videoFile = trim((string) ($cur['video_file'] ?? ''));
$audioFile = trim((string) ($cur['audio_file'] ?? ''));
$posterFile = trim((string) ($cur['video_poster'] ?? ''));

$videoUpload = church_media_upload('video_file', 'video');
$audioUpload = church_media_upload('audio_file', 'audio');
$posterUpload = church_poster_upload('video_poster');
if ($videoUpload['error'] !== '') {
    church_media_delete($posterUpload['file']);
    header("location:edit-sermon.php?id=$id&failed=" . $videoUpload['error']);
    exit;
}
if ($audioUpload['error'] !== '') {
    church_media_delete($videoUpload['file']);
    church_media_delete($posterUpload['file']);
    header("location:edit-sermon.php?id=$id&failed=" . $audioUpload['error']);
    exit;
}
$videoReplaced = false;
if ($videoUpload['file'] !== '') {
    church_media_delete($videoFile);
    $videoFile = $videoUpload['file'];
    $videoReplaced = true;
} elseif (!empty($_POST['remove_video_file'])) {
    church_media_delete($videoFile);
    $videoFile = '';
    $videoReplaced = true;
}
// A poster always belongs to the video it was taken from.
if ($posterUpload['file'] !== '') {
    church_media_delete($posterFile);
    $posterFile = $posterUpload['file'];
} elseif ($videoReplaced) {
    church_media_delete($posterFile);
    $posterFile = '';
}
if ($audioUpload['file'] !== '') {
    church_media_delete($audioFile);
    $audioFile = $audioUpload['file'];
} elseif (!empty($_POST['remove_audio_file'])) {
    church_media_delete($audioFile);
    $audioFile = '';
}

$q = $db->prepare("UPDATE sermons SET title=:t,series=:se,speaker=:sp,sermon_date=:d,scripture=:sc,description=:de,audio_url=:a,video_url=:v,youtube_id=:y,video_file=:vf,audio_file=:af,video_poster=:vp,duration=:du,status=:s WHERE id=:id");
$q->execute([':t'=>$title,':se'=>$series,':sp'=>$speaker,':d'=>($date==='' ? null : $date),':sc'=>$scripture,':de'=>$desc,':a'=>$audio,':v'=>$video,':y'=>$yt,':vf'=>$videoFile,':af'=>$audioFile,':vp'=>$posterFile,':du'=>$duration,':s'=>$status,':id'=>$id]);
header("location:manage-sermons.php?success=true"); exit;
