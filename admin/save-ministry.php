<?php
/** Admin: save ministry. */
include '../includes/connect.php';
include '../includes/church-functions.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) { header("location: sign-in.php"); exit; }
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) { header("location:add-ministry.php?failed=csrf"); exit; }
$name = trim($_POST['name'] ?? '');
$cat = ($_POST['category'] ?? 'ministry') === 'group' ? 'group' : 'ministry';
$desc = trim($_POST['description'] ?? '');
$leader = trim($_POST['leader'] ?? '');
$day = trim($_POST['meeting_day'] ?? '');
$time = trim($_POST['meeting_time'] ?? '');
$venue = trim($_POST['venue'] ?? '');
$wa = trim($_POST['whatsapp'] ?? '');
if ($name === '') { header("location:add-ministry.php?failed=validation"); exit; }
$slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
$q = $db->prepare("INSERT INTO ministries (name,slug,category,description,leader,meeting_day,meeting_time,venue,whatsapp,status) VALUES (:n,:s,:c,:d,:l,:da,:t,:v,:w,'active')");
$q->execute([':n'=>$name,':s'=>$slug,':c'=>$cat,':d'=>$desc,':l'=>$leader,':da'=>$day,':t'=>$time,':v'=>$venue,':w'=>$wa]);
header("location:add-ministry.php?success=true"); exit;
