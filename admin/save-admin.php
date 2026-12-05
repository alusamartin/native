<?php
/**
 * Create an admin account.
 *
 * CSRF-protected, POST only, PDO exclusively, passwords bcrypt-hashed. All
 * validation runs before anything is written — including the photo upload —
 * so a rejected account never leaves an orphaned file in uploads/.
 */
include '../includes/connect.php';
if (!isset($_SESSION['SESS_FIRST_NAME'])) {
    header("location: sign-in.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header("location:add-admin.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("location:add-admin.php?failed=csrf");
    exit;
}

$name     = trim((string) ($_POST['name'] ?? ''));
$email    = trim((string) ($_POST['email'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
// Never trimmed: a trailing space is a legitimate part of a password.
$password = (string) ($_POST['password'] ?? '');
$currentPassword = (string) ($_POST['current_password'] ?? '');
$mfaCode = (string) ($_POST['mfa_code'] ?? '');
$roleId   = (int) ($_POST['role_id'] ?? 0);

$stepUpError = admin_mfa_step_up_error($db, $currentPassword, $mfaCode);
if ($stepUpError !== '') {
    header('location:add-admin.php?failed=' . $stepUpError);
    exit;
}

if ($name === '') {
    header("location:add-admin.php?failed=validation");
    exit;
}
if (admin_username_problem($username) !== '') {
    header("location:add-admin.php?failed=username");
    exit;
}
if (admin_email_problem($email) !== '') {
    header("location:add-admin.php?failed=email");
    exit;
}
if (admin_password_problem($password) !== '') {
    header("location:add-admin.php?failed=password");
    exit;
}

/* A new account must start in a role this person is allowed to hand out. */
if ($roleId <= 0 || !admin_can_assign_role($roleId, $db)) {
    header("location:add-admin.php?failed=role");
    exit;
}

/* Two accounts sharing a username would make sign-in pick one at random. */
try {
    if (admin_username_taken($db, $username)) {
        header("location:add-admin.php?failed=taken");
        exit;
    }
} catch (Exception $e) {
    header("location:add-admin.php?failed=save");
    exit;
}

// Handle file upload
$avatarFile = '';
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file_name   = strtolower($_FILES['file']['name']);
    $file_ext    = substr($file_name, strrpos($file_name, '.') + 1);
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($file_ext, $allowed_ext)) {
        header("location:add-admin.php?failed=filetype");
        exit;
    }
    if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
        header("location:add-admin.php?failed=size");
        exit;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $_FILES['file']['tmp_name']);
    finfo_close($finfo);
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mime, $allowedMime)) {
        header("location:add-admin.php?failed=mime");
        exit;
    }
    $prefix        = 'efac_' . bin2hex(random_bytes(8));
    $new_file_name = $prefix . '.' . $file_ext;
    $path          = '../uploads/' . $new_file_name;
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
        header("location:add-admin.php?failed=upload");
        exit;
    }
    $avatarFile = $new_file_name;
}

$removeAvatar = function () use ($avatarFile) {
    if ($avatarFile !== '' && is_file('../uploads/' . basename($avatarFile))) {
        unlink('../uploads/' . basename($avatarFile));
    }
};

try {
    $db->beginTransaction();

    $q = $db->prepare(
        "INSERT INTO table_admin (name, email, username, password, file, role_id)
         VALUES (:name, :email, :username, :password, :file, :role_id)"
    );
    $q->execute([
        ':name'     => $name,
        ':email'    => $email,
        ':username' => $username,
        ':password' => hash_password($password),
        ':file'     => $avatarFile,
        ':role_id'  => $roleId,
    ]);

    $newId = (int) $db->lastInsertId();
    $auditStmt = $db->prepare(
        "SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions AS role_permissions
         FROM table_admin a LEFT JOIN roles r ON r.id = a.role_id
         WHERE a.id = :id LIMIT 1"
    );
    $auditStmt->execute([':id' => $newId]);
    $auditRow = $auditStmt->fetch(PDO::FETCH_ASSOC);
    if (!$auditRow) {
        admin_audit_abort($db, 'add-admin.php?failed=audit', $removeAvatar);
    }

    if (!admin_audit_log($db, [
        'action' => 'admin.created',
        'entity_id' => $newId,
        'entity_label' => (string) $auditRow['name'],
        'summary' => 'Created admin account with role ' . ((string) ($auditRow['role_name'] ?? '') ?: 'none'),
        'before' => null,
        'after' => admin_audit_admin_snapshot($auditRow, true),
    ])) {
        admin_audit_abort($db, 'add-admin.php?failed=audit', $removeAvatar);
    }

    $db->commit();
} catch (PDOException $e) {
    // 23000 is the unique index catching a duplicate that appeared between
    // the check above and this insert.
    admin_audit_abort(
        $db,
        'add-admin.php?failed=' . ($e->getCode() == 23000 ? 'taken' : 'save'),
        $removeAvatar
    );
} catch (Exception $e) {
    admin_audit_abort($db, 'add-admin.php?failed=save', $removeAvatar);
}

header("location:add-admin.php?success=true");
exit;
