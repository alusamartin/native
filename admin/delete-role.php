<?php
/**
 * Delete a role. CSRF-protected, POST only.
 *
 * A role is never deleted while people still hold it, and the locked System
 * Administrator role cannot be deleted at all.
 */
include '../includes/connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: roles.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: roles.php?error=csrf');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: roles.php?error=notfound');
    exit;
}

$currentPassword = (string) ($_POST['current_password'] ?? '');
$mfaCode = (string) ($_POST['mfa_code'] ?? '');

$find = $db->prepare("SELECT * FROM roles WHERE id = :id");
$find->execute([':id' => $id]);
$role = $find->fetch(PDO::FETCH_ASSOC);

if (!$role) {
    header('Location: roles.php?error=notfound');
    exit;
}
if ((int) $role['is_system'] === 1) {
    header('Location: roles.php?error=locked');
    exit;
}

/* The person deleting must hold every right the role holds. */
if (!admin_is_super($db)) {
    $mine = admin_role_permissions(admin_current($db) ?: []);
    if (array_diff(admin_role_permissions($role), $mine)) {
        header('Location: roles.php?error=rights');
        exit;
    }
}

$count = $db->prepare("SELECT COUNT(*) FROM table_admin WHERE role_id = :id");
$count->execute([':id' => $id]);
if ((int) $count->fetchColumn() > 0) {
    header('Location: roles.php?error=inuse');
    exit;
}

/* A role deletion is a rights change: require the password and a fresh code. */
$stepUpError = admin_mfa_step_up_error($db, $currentPassword, $mfaCode);
if ($stepUpError !== '') {
    header("Location: confirm-delete-role.php?id=$id&failed=$stepUpError");
    exit;
}

$before = admin_audit_role_snapshot($role);
try {
    $db->beginTransaction();
    $db->prepare("DELETE FROM roles WHERE id = :id AND is_system = 0")->execute([':id' => $id]);
    if (!admin_audit_log($db, [
        'action' => 'role.deleted',
        'entity_id' => $id,
        'entity_label' => (string) $role['name'],
        'summary' => 'Deleted role',
        'before' => $before,
        'after' => null,
    ])) {
        admin_audit_abort($db, 'roles.php?error=audit');
    }
    $db->commit();
} catch (Exception $e) {
    admin_audit_abort($db, 'roles.php?error=save');
}

$_SESSION['as_flash'] = ['type' => 'success', 'message' => 'Role deleted: ' . $role['name'] . '.'];
header('Location: roles.php?deleted=1');
exit;
