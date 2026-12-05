<?php
/** Downloadable iCalendar (.ics) file for an event. */
include __DIR__ . '/includes/connect.php';
include __DIR__ . '/includes/church-functions.php';
$id = (int)($_GET['id'] ?? 0);
try {
  $q = $db->prepare("SELECT * FROM events WHERE id=:id LIMIT 1");
  $q->execute([':id' => $id]);
  $row = $q->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { $row = false; }
if (!$row) { header("location: events.php"); exit; }
$start = church_event_start($row);
$end = church_event_end($row, $start);
if (!$start || !$end) { header("location: event-detail.php?id=" . $id); exit; }
$fmt = 'Ymd\THis';
$uid = 'event-' . $row['id'] . '@church.local';
$lines = [
  'BEGIN:VCALENDAR',
  'VERSION:2.0',
  'PRODID:-//Church//Events//EN',
  'BEGIN:VEVENT',
  'UID:' . $uid,
  'DTSTAMP:' . gmdate($fmt) . 'Z',
  'DTSTART:' . $start->format($fmt),
  'DTEND:' . $end->format($fmt),
  'SUMMARY:' . addcslashes($row['title'], ",;\\"),
];
if (!empty($row['venue'])) $lines[] = 'LOCATION:' . addcslashes($row['venue'], ",;\\");
$desc = trim(strip_tags($row['detail']));
if ($desc !== '') $lines[] = 'DESCRIPTION:' . addcslashes(mb_substr($desc, 0, 500), ",;\\\n");
$lines[] = 'END:VEVENT';
$lines[] = 'END:VCALENDAR';
$slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($row['title']));
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="event-' . $row['id'] . '-' . trim($slug, '-') . '.ics"');
echo implode("\r\n", $lines) . "\r\n";
exit;
