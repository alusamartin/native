<?php
/**
 * Admin Update Event Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:edit-event.php?failed=csrf");
    exit;
}

$id       = isset($_POST['id']) ? intval($_POST['id']) : 0;
$title    = trim($_POST['title'] ?? '');
$date     = trim($_POST['date'] ?? '');
$end_date = trim($_POST['end_date'] ?? '');
$time     = trim($_POST['time'] ?? '');
$venue    = trim($_POST['venue'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$detail   = trim($_POST['detail'] ?? '');
$startDt  = trim($_POST['start_datetime'] ?? '');
$endDt    = trim($_POST['end_datetime'] ?? '');

// Optional replacement photo; an empty upload keeps the current image.
$image = '';
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $file_name   = strtolower($_FILES['image']['name']);
    $file_ext    = substr($file_name, strrpos($file_name, '.') + 1);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_ext)) {
        header("location:edit-event.php?id=$id&failed=filetype");
        exit;
    }
    if ($_FILES['image']['size'] > 10 * 1024 * 1024) {
        header("location:edit-event.php?id=$id&failed=size");
        exit;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES['image']['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif'])) {
        header("location:edit-event.php?id=$id&failed=mime");
        exit;
    }
    $file_name_new = 'efac_' . bin2hex(random_bytes(8)) . '.' . $file_ext;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $file_name_new)) {
        header("location:edit-event.php?id=$id&failed=upload");
        exit;
    }
    $image = $file_name_new;
}

if ($id <= 0 || $title === '' || $date === '') {
    header("location:edit-event.php?id=$id&failed=validation");
    exit;
}

// Optional calendar datetimes (guarded: column may not exist on old installs)
$dtCols = [];
try {
    foreach ($db->query("SHOW COLUMNS FROM events")->fetchAll(PDO::FETCH_ASSOC) as $c) { $dtCols[] = $c['Field']; }
    if (!in_array('start_datetime', $dtCols)) { try { $db->exec("ALTER TABLE events ADD COLUMN start_datetime DATETIME NULL"); $dtCols[] = 'start_datetime'; } catch (Exception $e2) {} }
    if (!in_array('end_datetime', $dtCols)) { try { $db->exec("ALTER TABLE events ADD COLUMN end_datetime DATETIME NULL"); $dtCols[] = 'end_datetime'; } catch (Exception $e2) {} }
    if (!in_array('image', $dtCols)) { try { $db->exec("ALTER TABLE events ADD COLUMN image VARCHAR(255) NOT NULL DEFAULT ''"); $dtCols[] = 'image'; } catch (Exception $e2) {} }
} catch (Exception $e) {}
$normDt = function ($v) {
    $v = str_replace('T', ' ', trim($v));
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', $v)) return null;
    return substr($v, 0, 16) . ':00';
};

$set = "title = :title, detail = :detail, date = :date, time = :time, venue = :venue, phone = :phone, end_date = :end_date";
$params = [
    ':title'    => $title,
    ':detail'   => $detail,
    ':date'     => $date,
    ':time'     => $time,
    ':venue'    => $venue,
    ':phone'    => $phone,
    ':end_date' => $end_date,
    ':id'       => $id,
];
if (in_array('start_datetime', $dtCols)) { $set .= ", start_datetime = :start_datetime"; $params[':start_datetime'] = $normDt($startDt); }
if (in_array('end_datetime', $dtCols)) { $set .= ", end_datetime = :end_datetime"; $params[':end_datetime'] = $normDt($endDt); }
if ($image !== '' && in_array('image', $dtCols)) { $set .= ", image = :image"; $params[':image'] = $image; }

$q = $db->prepare("UPDATE events SET $set WHERE id = :id");
$q->execute($params);

header("location:edit-event.php?id=$id&success=true");
exit;
