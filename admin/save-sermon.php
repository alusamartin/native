<?php
/** Admin: save sermon. */
include '../includes/connect.php';
include '../includes/church-functions.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }
// PHP discards the whole POST when an upload exceeds post_max_size, leaving
// no fields at all — say "too large" rather than "enter a title".
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    header('location:add-sermon.php?failed=size');
    exit;
}
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) { header("location:add-sermon.php?failed=csrf"); exit; }
$title = trim($_POST['title'] ?? '');
$series = trim($_POST['series'] ?? '');
$speaker = trim($_POST['speaker'] ?? '');
$date = trim($_POST['date'] ?? '');
$scripture = trim($_POST['scripture'] ?? '');
$desc = trim($_POST['description'] ?? '');
$audio = trim($_POST['audio_url'] ?? '');
$video = trim($_POST['video_url'] ?? '');
$ytRaw = trim($_POST['youtube'] ?? '');
$duration = trim($_POST['duration'] ?? '');

// Uploaded sermon media (optional). Video and audio are validated and named
// by church_media_upload(); a rejected file sends the form back with a reason.
$videoUpload = church_media_upload('video_file', 'video');
$audioUpload = church_media_upload('audio_file', 'audio');
$posterUpload = church_poster_upload('video_poster');
if ($title === '') {
    church_media_delete($videoUpload['file']);
    church_media_delete($audioUpload['file']);
    church_media_delete($posterUpload['file']);
    header("location:add-sermon.php?failed=validation");
    exit;
}
if ($videoUpload['error'] !== '') {
    church_media_delete($posterUpload['file']);
    header('location:add-sermon.php?failed=' . $videoUpload['error']);
    exit;
}
if ($audioUpload['error'] !== '') {
    church_media_delete($videoUpload['file']);
    church_media_delete($posterUpload['file']);
    header('location:add-sermon.php?failed=' . $audioUpload['error']);
    exit;
}

$yt = church_youtube_id($ytRaw);
if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = '';
$q = $db->prepare("INSERT INTO sermons (title,series,speaker,sermon_date,scripture,description,audio_url,video_url,youtube_id,video_file,audio_file,video_poster,duration,status) VALUES (:t,:se,:sp,:d,:sc,:de,:a,:v,:y,:vf,:af,:vp,:du,'published')");
$q->execute([':t'=>$title,':se'=>$series,':sp'=>$speaker,':d'=>($date==='' ? null : $date),':sc'=>$scripture,':de'=>$desc,':a'=>$audio,':v'=>$video,':y'=>$yt,':vf'=>$videoUpload['file'],':af'=>$audioUpload['file'],':vp'=>$posterUpload['file'],':du'=>$duration]);
header("location:add-sermon.php?success=true"); exit;
