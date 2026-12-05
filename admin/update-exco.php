<?php
/**
 * Admin Update Exco Handler
 * CSRF-protected, uses PDO exclusively.
 */
include '../includes/connect.php';
session_start();
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:edit-exco.php?failed=csrf");
    exit;
}

$id     = isset($_POST['id']) ? intval($_POST['id']) : 0;
$name   = trim($_POST['name'] ?? '');
$office = trim($_POST['office'] ?? '');
$zone   = trim($_POST['zone'] ?? '');
$phone  = trim($_POST['phone'] ?? '');
$email  = trim($_POST['email'] ?? '');

if ($id <= 0 || $name === '' || $office === '') {
    header("location:edit-exco.php?id=$id&failed=validation");
    exit;
}

$q = $db->prepare(
    "UPDATE excos SET name = :name, office = :office, zone = :zone, phone = :phone, email = :email WHERE id = :id"
);
$q->execute([
    ':name'   => $name,
    ':office' => $office,
    ':zone'   => $zone,
    ':phone'  => $phone,
    ':email'  => $email,
    ':id'     => $id,
]);

header("location:edit-exco.php?id=$id&success=true");
exit;
