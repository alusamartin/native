<?php
/**
 * Update an admin account.
 *
 * CSRF-protected, POST only, PDO exclusively. An account may only be edited by
 * someone who holds every right it holds, the role must be one the editor may
 * hand out, and nobody may deactivate the account they are signed in with.
 *
 * The account write, session revocation and audit entry share one transaction.
 * A new photo is staged first; it is deleted if the transaction rolls back, and
 * the old photo is deleted only after the commit succeeds.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header("location:adminlist.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:edit-admin.php?id=" . (int) ($_POST['id'] ?? 0) . "&failed=csrf");
    exit;
}

$id           = (int) ($_POST['id'] ?? 0);
$name         = trim((string) ($_POST['name'] ?? ''));
$email        = trim((string) ($_POST['email'] ?? ''));
$username     = trim((string) ($_POST['username'] ?? ''));
// Never trimmed: a trailing space is a legitimate part of a password. Blank
// means "leave the current password alone".
$password     = (string) ($_POST['password'] ?? '');
$currentPassword = (string) ($_POST['current_password'] ?? '');
$mfaCode      = (string) ($_POST['mfa_code'] ?? '');
$roleId       = (int) ($_POST['role_id'] ?? 0);
$delete_photo = isset($_POST['delete_photo']) && $_POST['delete_photo'] === '1';
// A checked checkbox posts "1"; an unchecked one posts nothing at all. Treat
// anything that is not exactly "1" as off, so a stray empty value cannot
// reactivate an account by accident.
$isActive     = (($_POST['is_active'] ?? '') === '1') ? 1 : 0;

if ($id <= 0 || $name === '') {
    header("location:edit-admin.php?id=$id&failed=validation");
    exit;
}
if (admin_username_problem($username) !== '') {
    header("location:edit-admin.php?id=$id&failed=username");
    exit;
}
if (admin_email_problem($email) !== '') {
    header("location:edit-admin.php?id=$id&failed=email");
    exit;
}
if (admin_password_problem($password, false) !== '') {
    header("location:edit-admin.php?id=$id&failed=password");
    exit;
}

$current = $db->prepare(
    "SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions
     FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
     WHERE a.id = :id"
);
$current->execute([':id' => $id]);
$currentAdmin = $current->fetch();
if (!$currentAdmin) {
    header("location:adminlist.php?failed=notfound");
    exit;
}

/* You may not edit an account that holds more rights than you do. */
if (!admin_can_manage_user($currentAdmin, $db)) {
    header("location:adminlist.php?failed=denied");
    exit;
}

/* The chosen role must be one this person may hand out. */
if ($roleId <= 0 || !admin_can_assign_role($roleId, $db)) {
    header("location:edit-admin.php?id=$id&failed=role");
    exit;
}

/* Never leave the church without a working System Administrator. */
$chosen = $db->prepare("SELECT slug FROM roles WHERE id = :id");
$chosen->execute([':id' => $roleId]);
$chosenSlug = (string) $chosen->fetchColumn();
$currentIsActiveSuper = admin_is_active_super($currentAdmin);
$willRemainActiveSuper = $chosenSlug === 'super_admin' && $isActive === 1;
if (admin_removes_last_active_super($currentAdmin, $chosenSlug, $isActive, $db)) {
    header("location:edit-admin.php?id=$id&failed=lastsuper");
    exit;
}

/* Turning your own account off would lock you out immediately. */
if ($isActive === 0 && $id === (int) ($_SESSION['SESS_MEMBER_ID'] ?? 0)) {
    header("location:edit-admin.php?id=$id&failed=selflock");
    exit;
}

$roleChanged = (int) ($currentAdmin['role_id'] ?? 0) !== $roleId;
$activeChanged = (int) ($currentAdmin['is_active'] ?? 1) !== $isActive;
$passwordChanging = $password !== '';
$emailChanged = strcasecmp(trim((string) ($currentAdmin['email'] ?? '')), $email) !== 0;
$usernameChanged = strcmp((string) ($currentAdmin['username'] ?? ''), $username) !== 0;
$needsReauth = $roleChanged || $activeChanged || $passwordChanging || $emailChanged || $usernameChanged;
if ($needsReauth) {
    $stepUpError = admin_mfa_step_up_error($db, $currentPassword, $mfaCode);
    if ($stepUpError !== '') {
        header("location:edit-admin.php?id=$id&failed=$stepUpError");
        exit;
    }
}

$beforeAudit = admin_audit_admin_snapshot($currentAdmin);

/* Two accounts sharing a username would make sign-in pick one at random. */
try {
    if (admin_username_taken($db, $username, $id)) {
        header("location:edit-admin.php?id=$id&failed=taken");
        exit;
    }
} catch (Exception $e) {
    header("location:edit-admin.php?id=$id&failed=save");
    exit;
}

$currentFile = $currentAdmin['file'];
$newFile = $currentFile;
$newUpload = '';
$oldFileToDelete = '';

// Stage a replacement photo, but keep the old one until the transaction commits.
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file_name   = strtolower($_FILES['file']['name']);
    $file_ext    = substr($file_name, strrpos($file_name, '.') + 1);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_ext)) {
        header("location:edit-admin.php?id=$id&failed=filetype");
        exit;
    }
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        header("location:edit-admin.php?id=$id&failed=size");
        exit;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mime, $allowedMime)) {
        header("location:edit-admin.php?id=$id&failed=mime");
        exit;
    }
    $prefix        = 'efac_' . bin2hex(random_bytes(8));
    $new_file_name = $prefix . '.' . $file_ext;
    $path          = '../uploads/' . $new_file_name;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
        header("location:edit-admin.php?id=$id&failed=upload");
        exit;
    }
    $newUpload = $new_file_name;
    $newFile = $new_file_name;
    if ($currentFile !== '' && basename($currentFile) !== basename($newFile)) {
        $oldFileToDelete = $currentFile;
    }
} elseif ($delete_photo) {
    $newFile = '';
    $oldFileToDelete = $currentFile;
}

$removeUpload = function () use ($newUpload) {
    if ($newUpload === '') {
        return;
    }
    $safeNew = basename($newUpload);
    if ($safeNew !== '' && is_file('../uploads/' . $safeNew)) {
        unlink('../uploads/' . $safeNew);
    }
};
$abortUpdate = function ($failure) use ($db, $id, $removeUpload) {
    admin_audit_abort($db, "edit-admin.php?id=$id&failed=$failure", $removeUpload);
};

try {
    $db->beginTransaction();

    /* Serialize changes that could remove an active super. The pre-check
     * above is friendly; this locking read is the concurrency-safe one. */
    if ($currentIsActiveSuper && !$willRemainActiveSuper
        && count(admin_lock_active_supers($db)) <= 1) {
        $abortUpdate('lastsuper');
    }

    /* Revoke before changing access. If this fails, the account keeps both its
     * old details and old sessions; it never gets new rights with a live session. */
    $revoked = 0;
    if ($needsReauth) {
        $revoked = admin_session_version_bump($db, $id);
        if ($revoked === false || $revoked < 1) {
            $abortUpdate('revoke');
        }
    }

    // Handle password: blank keeps the one already stored.
    $passwordClause = '';
    $passwordParams = [];
    if ($password !== '') {
        $passwordClause = ', password = :password';
        $passwordParams[':password'] = hash_password($password);
    }

    $q = $db->prepare(
        "UPDATE table_admin
         SET name = :name, email = :email, username = :username, file = :file,
             role_id = :role_id, is_active = :is_active $passwordClause
         WHERE id = :id"
    );
    $q->execute([
        ':name'      => $name,
        ':email'     => $email,
        ':username'  => $username,
        ':file'      => $newFile,
        ':role_id'   => $roleId,
        ':is_active' => $isActive,
        ':id'        => $id,
    ] + $passwordParams);

    /* Re-check after the write as well. A concurrent change may have removed
     * the other active super between the request check and this transaction. */
    if ($currentIsActiveSuper && !$willRemainActiveSuper && admin_super_count($db) < 1) {
        $abortUpdate('lastsuper');
    }

    $auditStmt = $db->prepare(
        "SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions
         FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
         WHERE a.id = :id LIMIT 1"
    );
    $auditStmt->execute([':id' => $id]);
    $auditRow = $auditStmt->fetch(PDO::FETCH_ASSOC);
    if (!$auditRow) {
        $abortUpdate('save');
    }

    $auditSummary = 'Admin account details, role or status changed';
    if ($passwordChanging) {
        $auditSummary .= '; password changed';
    }
    if ($revoked > 0) {
        $auditSummary .= '; sessions revoked: ' . $revoked;
    }
    if (!admin_audit_log($db, [
        'action' => 'admin.updated',
        'entity_id' => $id,
        'entity_label' => (string) $auditRow['name'],
        'summary' => $auditSummary,
        'before' => $beforeAudit,
        'after' => admin_audit_admin_snapshot($auditRow, $password !== ''),
    ])) {
        $abortUpdate('audit');
    }

    $db->commit();
} catch (PDOException $e) {
    $abortUpdate($e->getCode() == 23000 ? 'taken' : 'save');
} catch (Exception $e) {
    $abortUpdate('save');
}

/* The new row is committed; only now is the replaced photo safe to remove. */
if ($oldFileToDelete !== '') {
    $safeOld = basename($oldFileToDelete);
    if ($safeOld !== '' && $safeOld !== basename($newFile) && is_file('../uploads/' . $safeOld)) {
        unlink('../uploads/' . $safeOld);
    }
}

header("location:edit-admin.php?id=$id&success=true");
exit;
