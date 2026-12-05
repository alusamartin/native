<?php
/**
 * Admin Save Exco (Leadership) Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:add-exco.php?failed=csrf");
    exit;
}

$name   = trim($_POST['name'] ?? '');
$office = trim($_POST['office'] ?? '');
$zone   = trim($_POST['zone'] ?? '');
$phone  = trim($_POST['phone'] ?? '');
$email  = trim($_POST['email'] ?? '');

if ($name === '' || $office === '') {
    header("location:add-exco.php?failed=validation");
    exit;
}

$q = $db->prepare(
    "INSERT INTO excos (name, office, zone, phone, email) VALUES (:name, :office, :zone, :phone, :email)"
);
$q->execute([
    ':name'   => $name,
    ':office' => $office,
    ':zone'   => $zone,
    ':phone'  => $phone,
    ':email'  => $email,
]);

header("location:add-exco.php?success=true");
exit;
