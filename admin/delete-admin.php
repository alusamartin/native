<?php
/**
 * Delete an admin user. Prevents self-deletion. CSRF-protected.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header("location:adminlist.php?failed=invalid");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:adminlist.php?failed=csrf");
    exit;
}

// The form carries the id in the query string; accept it in the body too, so
// the two never have to agree.
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
    header("location:adminlist.php?failed=invalid");
    exit;
}

$currentPassword = (string) ($_POST['current_password'] ?? '');
$mfaCode = (string) ($_POST['mfa_code'] ?? '');

// Prevent deleting yourself
$currentId = $_SESSION['SESS_MEMBER_ID'] ?? 0;
if ($id == $currentId) {
    header("location:adminlist.php?failed=self");
    exit;
}

$find = $db->prepare(
    "SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions
     FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
     WHERE a.id = :id"
);
$find->execute([':id' => $id]);
$target = $find->fetch(PDO::FETCH_ASSOC);
if (!$target) {
    header("location:adminlist.php?failed=notfound");
    exit;
}

// You may not remove an account that holds more rights than your own.
if (!admin_can_manage_user($target, $db)) {
    header("location:adminlist.php?failed=denied");
    exit;
}

// The last active System Administrator keeps the church's way back in.
// Inactive supers cannot sign in, so they do not count.
if (admin_removes_last_active_super($target, null, 0, $db)) {
    header("location:adminlist.php?failed=lastsuper");
    exit;
}

/* Deleting an account needs both the password and a fresh authenticator code,
 * so an old session cannot remove somebody on its own. */
$stepUpError = admin_mfa_step_up_error($db, $currentPassword, $mfaCode);
if ($stepUpError !== '') {
    header("location:confirm-delete-admin.php?id=$id&failed=$stepUpError");
    exit;
}

$beforeAudit = admin_audit_admin_snapshot($target);
try {
    $db->beginTransaction();

    /* Serialize with role changes and other deletions of active supers. */
    if (admin_is_active_super($target) && count(admin_lock_active_supers($db)) <= 1) {
        admin_audit_abort($db, 'adminlist.php?failed=lastsuper');
    }

    $q = $db->prepare("DELETE FROM table_admin WHERE id = :id");
    $q->execute([':id' => $id]);

    /* Re-check after the delete so no path can leave zero active supers. */
    if (admin_is_active_super($target) && admin_super_count($db) < 1) {
        admin_audit_abort($db, 'adminlist.php?failed=lastsuper');
    }

    if (!admin_audit_log($db, [
        'action' => 'admin.deleted',
        'entity_id' => $id,
        'entity_label' => (string) $target['name'],
        'summary' => 'Deleted admin account with role ' . ((string) ($target['role_name'] ?? '') ?: 'none'),
        'before' => $beforeAudit,
        'after' => null,
    ])) {
        admin_audit_abort($db, 'adminlist.php?failed=audit');
    }

    $db->commit();
} catch (Exception $e) {
    admin_audit_abort($db, 'adminlist.php?failed=save');
}

header("location:adminlist.php?success=true");
exit;
