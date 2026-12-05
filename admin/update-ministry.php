<?php
/** Admin: update ministry. */
include '../includes/connect.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) { header("location:manage-ministries.php?failed=csrf"); exit; }
$id = (int)($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$cat = ($_POST['category'] ?? 'ministry') === 'group' ? 'group' : 'ministry';
$desc = trim($_POST['description'] ?? '');
$leader = trim($_POST['leader'] ?? '');
$day = trim($_POST['meeting_day'] ?? '');
$time = trim($_POST['meeting_time'] ?? '');
$venue = trim($_POST['venue'] ?? '');
$wa = trim($_POST['whatsapp'] ?? '');
$status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
if ($id <= 0 || $name === '') { header("location:manage-ministries.php?failed=validation"); exit; }
$slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
$q = $db->prepare("UPDATE ministries SET name=:n,slug=:s,category=:c,description=:d,leader=:l,meeting_day=:da,meeting_time=:t,venue=:v,whatsapp=:w,status=:st WHERE id=:id");
$q->execute([':n'=>$name,':s'=>$slug,':c'=>$cat,':d'=>$desc,':l'=>$leader,':da'=>$day,':t'=>$time,':v'=>$venue,':w'=>$wa,':st'=>$status,':id'=>$id]);
header("location:manage-ministries.php?success=true"); exit;
