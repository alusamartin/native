<?php
/** Export newsletter subscribers as CSV. */
include '../includes/connect.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }
try { $rows = $db->query("SELECT email, name, created_at FROM newsletter_subscribers ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC); }
catch (Exception $e) { $rows = []; }
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="subscribers-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['email', 'name', 'subscribed_at']);
foreach ($rows as $r) { fputcsv($out, [$r['email'], $r['name'], $r['created_at']]); }
fclose($out);
exit;
