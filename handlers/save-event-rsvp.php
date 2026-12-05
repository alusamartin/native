<?php
/** Save event RSVP — CSRF-protected, PDO only. */
include __DIR__ . '/../includes/connect.php';
include __DIR__ . '/../includes/church-functions.php';
$eventId = (int)($_POST['event_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$guests = (int)($_POST['guests'] ?? 1);
$notes = trim($_POST['notes'] ?? '');
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: ../event-detail.php?id=' . $eventId . '&rsvp_error=1#rsvp'); exit;
}
if ($eventId <= 0) {
    header('Location: ../events.php'); exit;
}
try {
    $chk = $db->prepare("SELECT id FROM events WHERE id=:id LIMIT 1");
    $chk->execute([':id' => $eventId]);
    if (!$chk->fetch()) throw new Exception('missing');
} catch (Exception $e) {
    header('Location: ../events.php'); exit;
}
if ($name === '' || $phone === '') {
    header('Location: ../event-detail.php?id=' . $eventId . '&rsvp_error=1#rsvp'); exit;
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
if ($guests < 1) $guests = 1;
if ($guests > 20) $guests = 20;
$q = $db->prepare("INSERT INTO event_registrations (event_id,name,email,phone,guests,notes,status) VALUES (:e,:n,:em,:p,:g,:no,'registered')");
$q->execute([':e'=>$eventId,':n'=>$name,':em'=>$email,':p'=>$phone,':g'=>$guests,':no'=>$notes]);
header('Location: ../event-detail.php?id=' . $eventId . '&rsvp=1#rsvp'); exit;
